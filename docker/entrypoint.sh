#!/bin/sh
# Arranque del contenedor. La misma imagen cumple varios papeles según CONTAINER_ROLE:
#   web        Apache sirviendo la app (por defecto). Se puede tener varias copias.
#   worker     Procesa la cola de trabajos (correos y tareas en segundo plano).
#   scheduler  Corre las tareas programadas (limpieza de la auditoría, etc.). Solo una copia.
#   migrate    Aplica las migraciones y termina. Se corre una vez antes de los demás.
set -e

if [ "${APP_ENV:-production}" = "production" ]; then
    # Arma las cachés de configuración, rutas, vistas y eventos con las variables de este servidor.
    php artisan optimize --no-interaction
fi

case "${CONTAINER_ROLE:-web}" in
    web)
        exec "$@"
        ;;
    worker)
        exec php artisan queue:work --tries=3 --backoff=10 --max-time=3600 --no-interaction
        ;;
    scheduler)
        exec php artisan schedule:work --no-interaction
        ;;
    migrate)
        exec php artisan migrate --force --no-interaction
        ;;
    *)
        echo "CONTAINER_ROLE desconocido: ${CONTAINER_ROLE}. Usa web, worker, scheduler o migrate." >&2
        exit 1
        ;;
esac
