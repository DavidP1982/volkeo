#!/usr/bin/env bash
# Prepara Google Cloud para el servidor de pruebas de Volkeo.
#
# Se corre UNA vez, en Cloud Shell (la terminal dentro del navegador en
# console.cloud.google.com), con el proyecto ya creado y la facturación activa.
# Se puede volver a correr sin problema: lo que ya existe se deja igual.
#
# Crea:
#   - Artifact Registry "volkeo" (donde se guardan las imágenes)
#   - Cloud SQL para MySQL 8.4 "volkeo-staging", la instancia más chica
#   - Base "volkeo" y usuario "volkeo" con contraseña aleatoria
#   - Secretos APP_KEY y contraseña de la base en Secret Manager
#   - Cuenta de servicio con la que corre la aplicación
#   - Cuenta de servicio con la que GitHub publica, sin llaves (Workload Identity Federation)
#
# Al final imprime tres valores NO secretos para GitHub.
# Ninguna contraseña sale de Google Cloud ni se imprime.
#
# Uso:  bash setup-gcp.sh [ID_DEL_PROYECTO]
set -euo pipefail

PROJECT_ID="${1:-$(gcloud config get-value project 2>/dev/null)}"
REGION="${REGION:-us-central1}"
GITHUB_REPO="DavidP1982/volkeo"
GITHUB_REPO_ID="1485068184"   # id numérico del repositorio; no cambia aunque se renombre
SQL_INSTANCE="volkeo-staging"
RUN_SA="volkeo-staging-run"
DEPLOY_SA="volkeo-deployer"
POOL="github"
PROVIDER="volkeo-repo"

paso() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
ya_existe() { printf '    (ya existía, se deja igual)\n'; }

# Una cuenta de servicio recién creada tarda unos segundos en "existir" para IAM.
# Reintenta el comando hasta 12 veces, cada 10 segundos.
reintentar() {
  local i
  for i in $(seq 1 12); do
    if "$@" >/dev/null 2>&1; then return 0; fi
    echo "    Esperando a que Google termine de crear la cuenta ($i/12)..."
    sleep 10
  done
  "$@" >/dev/null
}

if [ -z "$PROJECT_ID" ]; then
  echo "No sé en qué proyecto trabajar. Corre:  bash setup-gcp.sh ID_DEL_PROYECTO"
  exit 1
fi

gcloud config set project "$PROJECT_ID" >/dev/null
PROJECT_NUMBER="$(gcloud projects describe "$PROJECT_ID" --format='value(projectNumber)')"
echo "Proyecto: $PROJECT_ID ($PROJECT_NUMBER), región $REGION"

paso "1/7 Activando servicios de Google Cloud (tarda 1 o 2 minutos)"
gcloud services enable \
  run.googleapis.com \
  sqladmin.googleapis.com \
  artifactregistry.googleapis.com \
  secretmanager.googleapis.com \
  iam.googleapis.com \
  iamcredentials.googleapis.com \
  sts.googleapis.com \
  cloudresourcemanager.googleapis.com

paso "2/7 Creando el almacén de imágenes (Artifact Registry)"
if gcloud artifacts repositories describe volkeo --location "$REGION" >/dev/null 2>&1; then
  ya_existe
else
  gcloud artifacts repositories create volkeo \
    --repository-format docker --location "$REGION" \
    --description "Imágenes de Volkeo"
fi
# Guardar solo las 5 imágenes más recientes para no pagar almacenamiento de más.
cat > /tmp/volkeo-cleanup.json <<'JSON'
[
  {"name": "conservar-recientes", "action": {"type": "Keep"}, "mostRecentVersions": {"keepCount": 5}},
  {"name": "borrar-viejas", "action": {"type": "Delete"}, "condition": {"olderThan": "604800s"}}
]
JSON
gcloud artifacts repositories set-cleanup-policies volkeo \
  --location "$REGION" --policy /tmp/volkeo-cleanup.json --no-dry-run --quiet >/dev/null

paso "3/7 Creando la base de datos MySQL 8.4 (tarda de 5 a 10 minutos)"
if gcloud sql instances describe "$SQL_INSTANCE" >/dev/null 2>&1; then
  ya_existe
else
  gcloud sql instances create "$SQL_INSTANCE" \
    --database-version MYSQL_8_4 \
    --edition enterprise \
    --tier db-f1-micro \
    --region "$REGION" \
    --availability-type zonal \
    --storage-type SSD \
    --storage-size 10 \
    --storage-auto-increase \
    --backup-start-time 08:00 \
    --retained-backups-count 3
fi

if gcloud sql databases describe volkeo --instance "$SQL_INSTANCE" >/dev/null 2>&1; then
  echo "    Base volkeo: ya existía"
else
  gcloud sql databases create volkeo --instance "$SQL_INSTANCE" \
    --charset utf8mb4 --collation utf8mb4_unicode_ci
fi

paso "4/7 Creando contraseñas y llaves en Secret Manager"
crear_secreto() {
  local nombre="$1" valor="$2"
  if gcloud secrets describe "$nombre" >/dev/null 2>&1; then
    echo "    $nombre: ya existía"
    return 1
  fi
  printf '%s' "$valor" | gcloud secrets create "$nombre" --replication-policy automatic --data-file=- >/dev/null
  echo "    $nombre: creado"
}

crear_secreto volkeo-staging-app-key "base64:$(openssl rand -base64 32)" || true

crear_secreto volkeo-staging-db-password "$(openssl rand -base64 30 | tr -d '/+=' | cut -c1-32)" || true

# El usuario de la base usa la contraseña guardada en el secreto.
if gcloud sql users list --instance "$SQL_INSTANCE" --format='value(name)' | grep -qx volkeo; then
  echo "    Usuario volkeo de la base: ya existía"
else
  gcloud sql users create volkeo --host % --instance "$SQL_INSTANCE" \
    --password "$(gcloud secrets versions access latest --secret volkeo-staging-db-password)"
fi

paso "5/7 Creando la cuenta con la que corre la aplicación"
RUN_SA_EMAIL="${RUN_SA}@${PROJECT_ID}.iam.gserviceaccount.com"
gcloud iam service-accounts describe "$RUN_SA_EMAIL" >/dev/null 2>&1 || \
  gcloud iam service-accounts create "$RUN_SA" --display-name "Volkeo pruebas (aplicación)"
reintentar gcloud projects add-iam-policy-binding "$PROJECT_ID" \
  --member "serviceAccount:${RUN_SA_EMAIL}" --role roles/cloudsql.client --condition None --quiet
for s in volkeo-staging-app-key volkeo-staging-db-password; do
  reintentar gcloud secrets add-iam-policy-binding "$s" \
    --member "serviceAccount:${RUN_SA_EMAIL}" --role roles/secretmanager.secretAccessor --quiet
done

paso "6/7 Creando la cuenta con la que GitHub publica"
DEPLOY_SA_EMAIL="${DEPLOY_SA}@${PROJECT_ID}.iam.gserviceaccount.com"
gcloud iam service-accounts describe "$DEPLOY_SA_EMAIL" >/dev/null 2>&1 || \
  gcloud iam service-accounts create "$DEPLOY_SA" --display-name "Volkeo despliegue desde GitHub"
for role in roles/run.admin roles/artifactregistry.writer roles/browser; do
  reintentar gcloud projects add-iam-policy-binding "$PROJECT_ID" \
    --member "serviceAccount:${DEPLOY_SA_EMAIL}" --role "$role" --condition None --quiet
done
# Puede asignar la cuenta de la aplicación a Cloud Run, y nada más.
reintentar gcloud iam service-accounts add-iam-policy-binding "$RUN_SA_EMAIL" \
  --member "serviceAccount:${DEPLOY_SA_EMAIL}" --role roles/iam.serviceAccountUser --quiet

paso "7/7 Conectando GitHub sin llaves (Workload Identity Federation)"
gcloud iam workload-identity-pools describe "$POOL" --location global >/dev/null 2>&1 || \
  gcloud iam workload-identity-pools create "$POOL" --location global --display-name "GitHub"
gcloud iam workload-identity-pools providers describe "$PROVIDER" \
  --workload-identity-pool "$POOL" --location global >/dev/null 2>&1 || \
  gcloud iam workload-identity-pools providers create-oidc "$PROVIDER" \
    --workload-identity-pool "$POOL" --location global \
    --display-name "Repositorio volkeo" \
    --issuer-uri "https://token.actions.githubusercontent.com" \
    --attribute-mapping "google.subject=assertion.sub,attribute.repository_id=assertion.repository_id,attribute.ref=assertion.ref" \
    --attribute-condition "assertion.repository_id == '${GITHUB_REPO_ID}'"
reintentar gcloud iam service-accounts add-iam-policy-binding "$DEPLOY_SA_EMAIL" \
  --role roles/iam.workloadIdentityUser \
  --member "principalSet://iam.googleapis.com/projects/${PROJECT_NUMBER}/locations/global/workloadIdentityPools/${POOL}/attribute.repository_id/${GITHUB_REPO_ID}" \
  --quiet

WIF_PROVIDER="projects/${PROJECT_NUMBER}/locations/global/workloadIdentityPools/${POOL}/providers/${PROVIDER}"

printf '\n\033[1;32m¡Listo!\033[0m Copia estos tres valores (no son secretos) y pégalos en el chat con Claude\n'
printf 'o en GitHub > Settings > Secrets and variables > Actions > Variables:\n\n'
echo "GCP_PROJECT_ID=${PROJECT_ID}"
echo "GCP_WIF_PROVIDER=${WIF_PROVIDER}"
echo "GCP_DEPLOY_SA=${DEPLOY_SA_EMAIL}"
printf '\nLiga del servidor de pruebas (funcionará después del primer despliegue):\n'
echo "https://volkeo-staging-${PROJECT_NUMBER}.${REGION}.run.app"
