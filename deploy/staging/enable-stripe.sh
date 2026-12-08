#!/usr/bin/env bash
# Guarda las llaves de Stripe para que el servidor de pruebas cobre en modo de
# prueba (COM-03): la llave secreta y el secreto de firma del webhook.
#
# Se corre en Cloud Shell, con el proyecto de pruebas. Las llaves se pegan sin
# que se vean en pantalla, se guardan en Secret Manager y nunca se imprimen ni
# quedan en el historial. Solo acepta llaves de MODO DE PRUEBA (sk_test_ o
# rk_test_): el servidor de pruebas nunca cobra dinero real.
#
# Después, en GitHub, crea la variable STRIPE_ENABLED con valor true (ver
# docs/cobro.md) y vuelve a publicar.
#
# Uso:  bash enable-stripe.sh [ID_DEL_PROYECTO]
set -euo pipefail

PROJECT_ID="${1:-$(gcloud config get-value project 2>/dev/null)}"
if [ -z "$PROJECT_ID" ]; then
  echo "Indica el proyecto: bash enable-stripe.sh ID_DEL_PROYECTO" >&2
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

read -r -s -p "Pega la llave secreta de Stripe en modo de prueba (sk_test_ o rk_test_) y presiona Enter: " KEY
echo
if [[ "$KEY" != sk_test_* && "$KEY" != rk_test_* ]]; then
  echo "Esa no es una llave de modo de prueba. En el servidor de pruebas solo se usan llaves sk_test_ o rk_test_." >&2
  exit 1
fi

read -r -s -p "Pega el secreto de firma del webhook (whsec_) y presiona Enter: " WHSEC
echo
if [[ "$WHSEC" != whsec_* ]]; then
  echo "Ese no parece un secreto de webhook: debe empezar con whsec_." >&2
  exit 1
fi

save_secret "volkeo-staging-stripe-secret" "$KEY"
save_secret "volkeo-staging-stripe-webhook-secret" "$WHSEC"
unset KEY WHSEC

echo "Listo. Falta la variable STRIPE_ENABLED=true en GitHub y volver a publicar."
