#!/bin/sh
# Arranque del contenedor: arma las cachés de Laravel con las variables de este
# servidor (configuración, rutas, vistas y eventos) y levanta Apache.
set -e
if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan optimize --no-interaction
fi
exec "$@"
