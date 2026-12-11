# 0004. Modos de despliegue, escalado y varios colegios en una app

- Fecha: 2026-12-11
- Estado: aceptada (reemplaza la primera decisión del [ADR 0003](0003-producto-configurable-por-institucion.md))

## Contexto

SoftEduRed debe funcionar de tres formas con el mismo código: en la nube, en
un servidor del colegio y en un solo equipo local. En la nube debe poder
crecer. Al empezar, todo debe costar $0.

Las opciones gratis que hay en diciembre de 2026 son pocas:

- **Oracle Cloud Always Free.** Da hasta 2 núcleos Arm y 12 GB de RAM; antes
  de junio de 2026 eran 4 y 24. Recupera las VM ociosas.
- **Render y Koyeb.** Se duermen tras unos minutos sin uso, su base gratis
  vence o es mínima, y Koyeb pide tarjeta.
- **Neon.** Da 1 GB de Postgres por proyecto y se suspende tras 5 minutos sin
  uso.

Una instalación completa (app y base) por colegio no cabe en esos límites con
más de unos pocos colegios. Además, cada colegio nuevo sería un servidor que
mantener.

## Decisión

1. **Varios colegios en una sola app (multi-tenant) con una sola base.** Cada
   tabla con datos de un colegio lleva `school_id`, y un alcance global filtra
   todo por el colegio de la petición. En la nube, cada colegio tiene un
   subdominio. Se implementa en la fase B, con pruebas de que ningún colegio
   ve datos de otro.
2. **El modo de un solo colegio sigue existiendo.** Una instalación local o en
   el servidor del colegio es la misma app con un único colegio. No necesita
   subdominios.
3. **La app no guarda estado en el servidor web**, así que se pueden poner
   varias copias detrás de un balanceador:
   - Sesiones, caché, límites de peticiones y cola van en Redis (o en la base).
   - El escudo va en un almacenamiento compartido (`INSTITUTION_DISK=s3`:
     Cloudflare R2, S3 o MinIO).
   - `TRUSTED_PROXIES` hace que la app vea la IP real y el HTTPS.
4. **Una imagen con varios papeles** (`CONTAINER_ROLE`): `web` (se puede
   escalar), `worker` (cola), `scheduler` (tareas programadas, en un solo
   servidor a la vez) y `migrate` (corre antes de los demás).
5. **`deploy/compose.yaml` sirve para los tres modos.** Trae Caddy con HTTPS
   automático y balanceo, MariaDB y Redis. Solo cambia `SITE_ADDRESS`:
   - Nube: un dominio, con certificado de Let's Encrypt.
   - Red del colegio: un nombre local, con certificado interno de Caddy.
   - Un solo equipo: `localhost`.
6. **Pila gratis para empezar:**
   - Servidor: VM Arm de Oracle Always Free con Docker.
   - DNS, HTTPS y WAF: Cloudflare.
   - Escudos y copias cifradas: R2.
   - Correo: Resend.
   - Antibots: Turnstile.
   - Errores: Sentry.
   - Disponibilidad: UptimeRobot.

## Cómo quedó implementado (fase B)

- `TENANCY_MODE=single|multi`, `TENANCY_BASE_DOMAIN` y `TENANCY_DEFAULT_SCHOOL`.
  El middleware `ResolveSchool` va primero en el grupo web.
- La tabla `schools` (slug, dominio propio y activo) y `school_id` en todas las
  tablas con datos de un colegio, también los catálogos. Los roles son
  comunes. La migración crea el colegio por defecto con los datos existentes.
- `BelongsToSchool` agrega el alcance, llena `school_id` al crear y prohíbe
  cambiarlo. `SchoolRule::exists/unique` hace lo mismo en la validación.
- Usuario, documento, curso, periodo y catálogos son únicos por colegio. El
  correo es único en toda la plataforma: así los tokens de recuperación de
  contraseña, que van por correo, no se cruzan entre colegios.
- `softedured:crear-colegio` crea el colegio con sus catálogos, y
  `softedured:crear-admin --colegio=<slug>` crea su primera cuenta.
- `deploy/Caddyfile.multi` saca certificados bajo demanda solo para dominios
  que `/_tls/permitido` reconoce como de un colegio activo.

## Consecuencias

- Sumar un colegio es crear un registro, no un servidor. Las actualizaciones
  se despliegan una vez para todos.
- El aislamiento entre colegios depende del código. Por eso cada modelo con
  datos de un colegio debe usar el alcance, y hay pruebas automáticas que lo
  verifican. Si más adelante se usa Postgres, se puede sumar RLS como segunda
  barrera.
- Un colegio grande o que pida sus datos aparte puede tener su propia
  instalación con el mismo código, en modo de un solo colegio.
- Para crecer en la nube basta con más copias `web`
  (`--scale app=N`, o más VM detrás de un balanceador), una base administrada
  y Redis compartido. No hay que cambiar código.
- La VM gratis de Oracle puede quedarse sin capacidad o ser recuperada si
  está ociosa. Por eso las copias de seguridad diarias salen del servidor, a
  R2.
