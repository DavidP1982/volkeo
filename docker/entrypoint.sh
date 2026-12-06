#!/bin/sh
# Arranque del contenedor de Volkeo.
# Las variables de entorno (APP_KEY, DB_*) llegan de Cloud Run y Secret Manager,
# por eso la configuración se cachea al arrancar y no al construir la imagen.
set -e

php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction
php artisan event:cache --no-interaction

# Apache atiende como www-data: los archivos generados arriba deben ser suyos.
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
