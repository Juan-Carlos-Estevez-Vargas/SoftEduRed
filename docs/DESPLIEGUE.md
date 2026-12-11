# Despliegue

## Variables de producción

Parte de `.env.example` y cambia estas:

| Variable | Valor en producción | Por qué |
| --- | --- | --- |
| `APP_ENV` | `production` | Activa HTTPS forzado, cookie `Secure` y el rechazo de contraseñas filtradas |
| `APP_DEBUG` | `false` | No mostrar trazas a nadie |
| `APP_KEY` | `php artisan key:generate --show` | Cifra sesiones, datos personales y el hash de IP. Guárdala en un gestor de contraseñas: sin ella no se pueden leer los datos cifrados |
| `APP_PREVIOUS_KEYS` | Vacía (solo al rotar) | Llaves anteriores, separadas por comas, para leer lo cifrado antes de rotar |
| `SESSION_COOKIE` | `__Host-softedured` | El navegador solo acepta la cookie por HTTPS y para este dominio |
| `HASH_DRIVER`, `ARGON_MEMORY`, `ARGON_TIME` | `argon2id`, `65536`, `4` | Costo del cifrado de contraseñas |
| `MYSQL_ATTR_SSL_CA` | Ruta del certificado de la base | Cifra la conexión si la base está en otro servidor |
| `RATE_LIMIT_APP`, `RATE_LIMIT_WRITES`, `RATE_LIMIT_EXPORTS` | `240`, `60`, `5` | Peticiones por minuto |
| `APP_URL` | `https://...` | Enlaces de los correos |
| `DB_*` | Usuario propio con permisos solo sobre la base | Mínimo privilegio |
| `MAIL_*` | SMTP real | Enlaces de recuperación |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Claves del sitio en Cloudflare | Protección contra bots |
| `LEGAL_CONTROLLER_NAME`, `LEGAL_CONTROLLER_ID`, `LEGAL_CONTROLLER_EMAIL`, `LEGAL_CONTROLLER_ADDRESS`, `LEGAL_CONTROLLER_PHONE`, `INSTITUTION_CITY` | Opcional | Valores iniciales de la institución; después se cambian en la app (Institución) |
| `AUDIT_RETENTION_DAYS` | `730` | Días que se guarda la auditoría |
| `SEED_ADMIN_PASSWORD` | Vacía | `DemoSeeder` no corre en producción |

## Modos de despliegue

El mismo `deploy/compose.yaml` sirve para los tres modos; solo cambia
`SITE_ADDRESS` en `deploy/.env`. La razón está en el
[ADR 0004](adr/0004-modos-de-despliegue-y-multiples-colegios.md).

| Modo | `SITE_ADDRESS` | Certificado | Para qué |
| --- | --- | --- | --- |
| Nube | `colegio.ejemplo.edu.co` | Let's Encrypt, automático | Acceso desde internet, varios colegios |
| Servidor del colegio | `softedured.colegio.lan` | Interno de Caddy (se instala en los equipos) | Red local del colegio, sin internet |
| Un solo equipo | `localhost` | Interno de Caddy | Pruebas o un colegio pequeño |

Piezas del despliegue:

```text
Internet ─▶ Caddy (HTTPS, balanceo) ─▶ app × N (web) ─┬─▶ MariaDB
                                       worker (cola) ─┤
                                       scheduler ─────┴─▶ Redis (sesiones, caché, cola)
                                       migrate (una vez por despliegue)
```

## Pasos

```bash
cp deploy/.env.example deploy/.env     # nunca lo subas al repo
# Llena SITE_ADDRESS, APP_URL, DB_PASSWORD, DB_ROOT_PASSWORD, MAIL_*, TURNSTILE_*.
docker compose -f deploy/compose.yaml run --rm --no-deps app php artisan key:generate --show
# Copia la llave en APP_KEY de deploy/.env y guárdala también en tu gestor de contraseñas.
docker compose -f deploy/compose.yaml up -d --build
docker compose -f deploy/compose.yaml exec app php artisan db:seed --class=CatalogSeeder --force
# Primera cuenta de administración: imprime el enlace para crear la contraseña.
docker compose -f deploy/compose.yaml exec app php artisan softedured:crear-admin rectoria rectoria@colegio.edu.co
```

`migrate` corre las migraciones antes de que arranquen las demás piezas; el
`scheduler` borra la auditoría vieja cada día, así que no hace falta cron.

Luego, con esa cuenta, entra a **Institución** y pon el nombre, el NIT, el
correo para datos personales, el escudo y la escala de notas del SIEE. La
escala se fija cuando se registra la primera nota.

## Varios colegios en la nube

1. Compra o usa un dominio, por ejemplo `softedured.app`. Crea un registro DNS
   comodín `*.softedured.app` que apunte al servidor. En Cloudflare, déjalo en
   "solo DNS" para que Caddy pueda sacar los certificados.
2. En `deploy/.env` pon `TENANCY_MODE=multi`,
   `TENANCY_BASE_DOMAIN=softedured.app`, `CADDYFILE=Caddyfile.multi` y
   `APP_URL=https://softedured.app`.
3. Crea cada colegio y su primera cuenta:

```bash
dc="docker compose -f deploy/compose.yaml"
$dc exec app php artisan softedured:crear-colegio sanjose "Colegio San José"
$dc exec app php artisan softedured:crear-admin rectoria rectoria@sanjose.edu.co --colegio=sanjose
```

El colegio queda en `https://sanjose.softedured.app`. Caddy saca su
certificado la primera vez que alguien entra, después de preguntarle a la app
que el dominio sea de un colegio activo. Un colegio con dominio propio se crea
con `--dominio=notas.sanjose.edu.co`, y ese dominio debe apuntar al servidor.

Una instalación de un solo colegio (`TENANCY_MODE=single`) no necesita nada
de esto: el colegio por defecto se crea en la migración.

## Escalar

- **Más copias en el mismo servidor:**
  `docker compose -f deploy/compose.yaml up -d --scale app=3`. Caddy reparte
  las peticiones y saca de la rotación la copia que no responda en `/up`.
- **Varios servidores:** pon un balanceador (o Cloudflare) delante, usa una
  base y un Redis compartidos, `INSTITUTION_DISK=s3` (por ejemplo Cloudflare
  R2) y `TRUSTED_PROXIES` con las IP del balanceador. Solo un servidor debe
  correr `scheduler`; las tareas usan `onOneServer()` por si acaso.
- CI levanta este despliegue con dos copias de la app y comprueba que la
  sesión sirve en ambas.

## Pila gratis para empezar

| Pieza | Servicio | Límite gratis |
| --- | --- | --- |
| Servidor | Oracle Cloud Always Free, VM Arm | 2 núcleos, 12 GB de RAM, 200 GB de disco |
| DNS, HTTPS y WAF | Cloudflare | Sin costo |
| Escudos y copias | Cloudflare R2 | 10 GB |
| Correo | Resend | 3.000 correos al mes |
| Antibots | Cloudflare Turnstile | Sin costo |
| Errores | Sentry | Plan Developer |
| Disponibilidad | UptimeRobot | 50 monitores |

El único gasto opcional es el dominio. Oracle recupera las VM gratis que
pasan 7 días casi sin uso, y a veces no tiene capacidad: por eso las copias
diarias salen del servidor.

## Publicar una versión

1. Con todo fusionado y el CI en verde, entra a **Actions → Release → Run workflow**.
2. Deja la versión vacía para que se calcule desde los commits (`feat` sube la
   menor, `fix` el parche y `!` la mayor), o escríbela (por ejemplo `1.1.0`).
3. El flujo crea el tag `vX.Y.Z` y el release con las notas de los PR.
4. Pasa lo nuevo de `[Sin publicar]` en el [CHANGELOG](../CHANGELOG.md) a la versión publicada.

En cada colegio, actualizar es: bajar el tag nuevo, reconstruir la imagen y
correr `php artisan migrate --force` (con una copia de la base antes).

## Rotar la APP_KEY

Hazlo si la llave pudo filtrarse, o una vez al año:

1. Copia la llave actual en `APP_PREVIOUS_KEYS`.
2. Pon una nueva en `APP_KEY` (`php artisan key:generate --show`) y reinicia el contenedor.
3. Corre `php artisan softedured:recifrar` para cifrar todo con la llave nueva.
4. Quita la llave vieja de `APP_PREVIOUS_KEYS`. Todas las sesiones se cierran.

## Vuelta atrás

1. Vuelve a la imagen o al commit anterior y levanta de nuevo el contenedor.
2. Si la versión nueva trajo migraciones, `php artisan migrate:rollback --step=N`
   con N = número de migraciones nuevas. Antes, saca una copia de la base.

## Copias de seguridad

Programa un `mariadb-dump` diario, cífralo antes de sacarlo del servidor y
prueba restaurarlo al menos una vez por periodo académico:

```bash
mariadb-dump --single-transaction soft_edu_red | gzip | age -r "$LLAVE_PUBLICA_AGE" > respaldo-$(date +%F).sql.gz.age
```

Guarda la llave privada de `age` y la `APP_KEY` fuera del servidor: sin las dos
no se puede leer una copia.
