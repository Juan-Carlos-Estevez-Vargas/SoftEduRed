# Despliegue

## Variables de producción

Parte de `.env.example` y cambia estas:

| Variable | Valor en producción | Por qué |
| --- | --- | --- |
| `APP_ENV` | `production` | Activa HTTPS forzado, cookie `Secure` y el rechazo de contraseñas filtradas |
| `APP_DEBUG` | `false` | No mostrar trazas a nadie |
| `APP_KEY` | `php artisan key:generate --show` | Cifra sesiones y el hash de IP de la auditoría |
| `APP_URL` | `https://...` | Enlaces de los correos |
| `DB_*` | Usuario propio con permisos solo sobre la base | Mínimo privilegio |
| `MAIL_*` | SMTP real | Enlaces de recuperación |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Claves del sitio en Cloudflare | Protección contra bots |
| `LEGAL_CONTROLLER_NAME`, `LEGAL_CONTROLLER_ID`, `LEGAL_CONTROLLER_EMAIL`, `LEGAL_CONTROLLER_ADDRESS`, `LEGAL_CONTROLLER_PHONE`, `INSTITUTION_CITY` | Opcional | Valores iniciales de la institución; después se cambian en la app (Institución) |
| `AUDIT_RETENTION_DAYS` | `730` | Días que se guarda la auditoría |
| `SEED_ADMIN_PASSWORD` | Vacía | `DemoSeeder` no corre en producción |

## Pasos

```bash
docker compose build app
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=CatalogSeeder --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
# Primera cuenta de administración: imprime el enlace para crear la contraseña.
docker compose exec app php artisan softedured:crear-admin rectoria rectoria@colegio.edu.co
```

Luego, con esa cuenta, entra a **Institución** y pon el nombre, el NIT, el
correo para datos personales, el escudo y la escala de notas del SIEE. La
escala se fija cuando se registra la primera nota.

Programa las tareas diarias (borrar la auditoría vieja) con cron:

```cron
* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
```

Pon un proxy con TLS (Caddy, Nginx o el del proveedor) delante del contenedor
y redirige todo HTTP a HTTPS.

## Publicar una versión

1. Con todo fusionado y el CI en verde, entra a **Actions → Release → Run workflow**.
2. Deja la versión vacía para que se calcule desde los commits (`feat` sube la
   menor, `fix` el parche y `!` la mayor), o escríbela (por ejemplo `1.1.0`).
3. El flujo crea el tag `vX.Y.Z` y el release con las notas de los PR.
4. Pasa lo nuevo de `[Sin publicar]` en el [CHANGELOG](../CHANGELOG.md) a la versión publicada.

En cada colegio, actualizar es: bajar el tag nuevo, reconstruir la imagen y
correr `php artisan migrate --force` (con una copia de la base antes).

## Vuelta atrás

1. Vuelve a la imagen o al commit anterior y levanta de nuevo el contenedor.
2. Si la versión nueva trajo migraciones, `php artisan migrate:rollback --step=N`
   con N = número de migraciones nuevas. Antes, saca una copia de la base.

## Copias de seguridad

Programa un `mariadb-dump` diario fuera del servidor y prueba restaurarlo al
menos una vez por periodo académico.
