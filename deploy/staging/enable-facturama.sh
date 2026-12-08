#!/usr/bin/env bash
# Guarda el usuario y la contraseña de Facturama (sandbox) para que el
# servidor de pruebas timbre CFDI de prueba (COM-05).
#
# Se corre en Cloud Shell, con el proyecto de pruebas. Los datos se pegan sin
# que se vean en pantalla, se guardan en Secret Manager y nunca se imprimen ni
# quedan en el historial. Usa una cuenta del SANDBOX de Facturama
# (apisandbox.facturama.mx): el servidor de pruebas nunca timbra facturas reales.
#
# Después, en GitHub, crea la variable FACTURAMA_EXPEDITION_PLACE con el código
# postal del emisor (ver docs/cobro.md) y vuelve a publicar.
#
# Uso:  bash enable-facturama.sh [ID_DEL_PROYECTO]
set -euo pipefail

PROJECT_ID="${1:-$(gcloud config get-value project 2>/dev/null)}"
if [ -z "$PROJECT_ID" ]; then
  echo "Indica el proyecto: bash enable-facturama.sh ID_DEL_PROYECTO" >&2
  exit 1
fi

RUN_SA_EMAIL="volkeo-staging-run@${PROJECT_ID}.iam.gserviceaccount.com"
gcloud config set project "$PROJECT_ID" >/dev/null

save_secret() {
  local name="$1" value="$2"
  if gcloud secrets describe "$name" >/dev/null 2>&1; then
    printf '%s' "$value" | gcloud secrets versions add "$name" --data-file=- >/dev/null
  else
    printf '%s' "$value" | gcloud secrets create "$name" --replication-policy automatic --data-file=- >/dev/null
  fi
  gcloud secrets add-iam-policy-binding "$name" \
    --member "serviceAccount:${RUN_SA_EMAIL}" --role roles/secretmanager.secretAccessor --quiet >/dev/null
}

read -r -s -p "Usuario de Facturama (sandbox) y Enter: " FUSER
echo
read -r -s -p "Contraseña de Facturama (sandbox) y Enter: " FPASS
echo
if [ -z "$FUSER" ] || [ -z "$FPASS" ]; then
  echo "Faltan el usuario o la contraseña." >&2
  exit 1
fi

save_secret "volkeo-staging-facturama-user" "$FUSER"
save_secret "volkeo-staging-facturama-password" "$FPASS"
unset FUSER FPASS

echo "Listo. Falta la variable FACTURAMA_EXPEDITION_PLACE en GitHub y volver a publicar."
