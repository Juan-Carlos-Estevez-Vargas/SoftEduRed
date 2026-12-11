# Seguridad

Estado de cada punto del plan general en SoftEduRed. Leyenda: ✅ cumplido · 🟡 parcial · ❌ pendiente · ➖ no aplica.
El diagnóstico completo y el plan por fases están en el
[plan de mejoramiento](https://claude.ai/artifact/EeLCfPuwAaP56i2qRRtduy).

| Punto | Estado | Cómo se cumple / qué falta | Prueba |
| --- | --- | --- | --- |
| Ocultar API keys | 🟡 | Claves en `.env` (Turnstile, base de datos); falta rotar la clave vieja de reCAPTCHA | CI (`check-secrets`) |
| Eliminar secretos de git | 🟡 | `.env` ignorado y buscador en CI; la clave vieja sigue en el historial | CI |
| Autorización por fila y por rol | ✅ | Middleware `role:` por ruta; `Student::visibleTo()` y `StudentPolicy`: un acudiente ve solo a sus estudiantes, un docente solo a los de sus cursos | `AuthorizationTest` |
| Aislamiento entre colegios | ✅ | Cada tabla con datos de un colegio lleva `school_id`; `BelongsToSchool` filtra toda consulta y fija el colegio al crear (y prohíbe cambiarlo); `SchoolRule` en `exists`/`unique`; el dominio sin colegio activo da 404; Caddy solo saca certificados para dominios de colegios. El correo es único en toda la plataforma | `TenancyTest` (incluye una prueba que falla si un modelo con `school_id` no usa el filtro) |
| Bloquear manipulación de campos | 🟡 | Modelos con `#[Fillable]`; los controladores guardan solo lo validado; quién registra una nota o falta sale de la sesión; el rol solo se asigna al crear; las notas y faltas de estudiantes de otro curso se descartan. Falta un bloqueo en la base | `TeachingTest`, `AdminTest` |
| Proteger sesión y cookies | ✅ | Sesión cifrada, `HttpOnly`, `SameSite=Lax`, `Secure` en producción (prefijo `__Host-` recomendado), 60 min, páginas con sesión con `Cache-Control: no-store`, ID nuevo al entrar, `AuthenticateSession` y cierre en otros dispositivos | `AuthTest` |
| Hashear contraseñas | ✅ | Argon2id (64 MB, 4 pasadas; rehash al entrar si cambian los valores); mínimo 10 caracteres con letras y números; en producción, rechazo de contraseñas filtradas | `AuthTest`, `PasswordResetTest`, `EncryptionTest` |
| Encriptar datos sensibles | ✅ | Teléfono, dirección, observaciones de notas y notas de inasistencias cifrados en la base (AES-256 con firma); sesión y cookies cifradas; IP solo con HMAC; rotación de `APP_KEY` con `APP_PREVIOUS_KEYS` y `softedured:recifrar`; TLS hacia la base con `MYSQL_ATTR_SSL_CA`; copias cifradas | `EncryptionTest`, [DESPLIEGUE.md](DESPLIEGUE.md) |
| Parametrizar queries | 🟡 | El código nuevo usa Eloquent; el código de `legacy/` (que no se despliega) sigue concatenando | Semgrep en CI |
| Tokens CSRF en formularios | ✅ | `@csrf` en cada formulario; cerrar sesión solo por POST | `SecurityHeadersTest` |
| Control de acceso en cada ruta | ✅ | Grupos `auth` y `guest`; cuentas inactivas o sin rol no entran y se expulsan | `AuthTest` |
| Recuperación de cuenta segura | ✅ | Enlace por correo con token de un solo uso que vence en 60 min; misma respuesta exista o no el correo | `PasswordResetTest` |
| Errores sin detalles internos | 🟡 | Laravel con `APP_DEBUG=false` y `display_errors=Off` en Docker | `docker/php.ini` |
| Validar inputs | ✅ | Validación en el servidor en todos los formularios: documento y usuario con caracteres permitidos, fechas no futuras, notas de 0,0 a 5,0 con un decimal, llaves que existen; mensajes en español | `AuthTest`, `AdminTest`, `TeachingTest` |
| Sanitizar contenido | ✅ | Blade escapa toda la salida; ninguna vista usa `{!! !!}` | |
| Restringir archivos | ✅ | Solo el escudo: PNG o JPG revisado por contenido, máximo 512 KB y 1000 px; nombre del servidor; almacenamiento privado servido por una ruta con `nosniff` | `InstitutionTest` |
| Forzar HTTPS | 🟡 | `URL::forceScheme('https')` y HSTS en producción; falta la redirección en el servidor web | `SecurityHeadersTest` |
| Cabeceras de seguridad | ✅ | CSP sin `unsafe-inline`, `X-Frame-Options`, `nosniff` (también en archivos estáticos), `Referrer-Policy`, `Permissions-Policy`, COOP, CORP, `X-Permitted-Cross-Domain-Policies`, `X-Robots-Tag`; Apache sin versión y sin archivos ocultos. CI arranca la imagen y revisa las cabeceras | `SecurityHeadersTest`, `ci.yml` |
| Rate limiting | ✅ | Ingreso: 5 intentos por cuenta e IP por minuto y 20 por IP en las rutas de acceso. Toda la app: 240 por minuto por persona (o IP). Escrituras: 60 por minuto por persona y 180 por IP. Descargas: 5 por minuto. Respuesta 429 en español con `Retry-After`; todo configurable en `config/limits.php` | `AuthTest`, `RateLimitTest` |
| Protección contra bots | ✅ | Cloudflare Turnstile en ingreso y recuperación, validado en el servidor (falla cerrado) | `AuthTest` |
| Escanear dependencias | ✅ | Dependabot (acciones, Composer, Docker, Compose) con espera de 7 días y solo versiones soportadas (PHP 8.3 a 8.5, MariaDB 11, sin saltos mayores) + `composer audit` en CI | `dependabot.yml`, `ci.yml` |
| Análisis de código | ✅ | Semgrep (`p/php`, `p/owasp-top-ten`) en cada PR, Larastan nivel 8 | `ci.yml` |
| Mínimo privilegio | 🟡 | CI con `contents: read`; la base aún se documenta con usuario propio, no `root` | `ci.yml` |
| Acciones fijadas por SHA | ✅ | `uses: accion@<sha> # vX` | `.github/workflows/` |
| Auditoría de acciones de administración | ✅ | `audit_logs` guarda ingresos, fallos, bloqueos, cambios de contraseña, acciones de administración, notas y asistencia, con la IP con hash. Pantalla de consulta con filtros y exportación CSV protegida contra fórmulas; retención configurable | `AuditTest` |
| Datos personales (Ley 1581) | ✅ | Política, términos, autorización con prueba en `consents`, descarga de los datos propios y registro en auditoría | `LegalTest`, [LEGAL.md](LEGAL.md) |
| Puntaje del repo | ✅ | OpenSSF Scorecard en cada push a la rama principal y cada semana, con insignia en el README | `scorecard.yml` |

## Lo que se activa a mano

- Poner los datos reales del responsable en `LEGAL_CONTROLLER_*` y que la institución revise la política (ver [LEGAL.md](LEGAL.md)).
- Borrar la clave secreta de reCAPTCHA expuesta (la app ya usa Turnstile).
- Crear el sitio en Cloudflare Turnstile y poner `TURNSTILE_SITE_KEY` y `TURNSTILE_SECRET_KEY` en el servidor.
- GitHub → Settings → Code security: Secret scanning, Push protection, Dependabot alerts, Private vulnerability reporting.
- GitHub → Settings → Rules: rama principal protegida (PR obligatorio, CI en verde, sin force push).
- 2FA en GitHub y en cada proveedor.
