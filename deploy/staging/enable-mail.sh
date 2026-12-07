#!/usr/bin/env bash
# Guarda la llave de Resend para que el servidor de pruebas envíe correos
# (invitaciones, recuperación de contraseña y avisos de bloqueo).
#
# Se corre en Cloud Shell, con el proyecto de pruebas. La llave se pega sin
# que se vea en pantalla, se guarda en Secret Manager y nunca se imprime ni
# queda en el historial. Se puede volver a correr para cambiar la llave.
#
# Después, en GitHub, crea la variable MAIL_FROM_ADDRESS (ver
# docs/despliegue-pruebas.md) y vuelve a publicar.
#
# Uso:  bash enable-mail.sh [ID_DEL_PROYECTO]
set -euo pipefail

PROJECT_ID="${1:-$(gcloud config get-value project 2>/dev/null)}"
if [ -z "$PROJECT_ID" ]; then
  echo "Indica el proyecto: bash enable-mail.sh ID_DEL_PROYECTO" >&2
  exit 1
fi

SECRET="volkeo-staging-mail-password"
RUN_SA_EMAIL="volkeo-staging-run@${PROJECT_ID}.iam.gserviceaccount.com"

gcloud config set project "$PROJECT_ID" >/dev/null

read -r -s -p "Pega la llave de Resend (empieza con re_) y presiona Enter: " KEY
echo
if [[ "$KEY" != re_* ]]; then
  echo "Esa no parece una llave de Resend: debe empezar con re_." >&2
  exit 1
fi

if gcloud secrets describe "$SECRET" >/dev/null 2>&1; then
  printf '%s' "$KEY" | gcloud secrets versions add "$SECRET" --data-file=- >/dev/null
  echo "Llave actualizada."
else
  printf '%s' "$KEY" | gcloud secrets create "$SECRET" --replication-policy automatic --data-file=- >/dev/null
  echo "Llave guardada."
fi
unset KEY

gcloud secrets add-iam-policy-binding "$SECRET" \
  --member "serviceAccount:${RUN_SA_EMAIL}" --role roles/secretmanager.secretAccessor --quiet >/dev/null

echo "Listo. Falta la variable MAIL_FROM_ADDRESS en GitHub y volver a publicar."
