# Seguridad

Estado de cada punto del plan general en SoftEduRed. Leyenda: ✅ cumplido · 🟡 parcial · ❌ pendiente · ➖ no aplica.
El diagnóstico completo y el plan por fases están en el
[plan de mejoramiento](https://claude.ai/artifact/EeLCfPuwAaP56i2qRRtduy).

| Punto | Estado | Cómo se cumple / qué falta | Prueba |
| --- | --- | --- | --- |
| Ocultar API keys | 🟡 | Claves de reCAPTCHA y base de datos en `.env`; falta rotar la clave expuesta | CI (`check-secrets`) |
| Eliminar secretos de git | 🟡 | `.env` ignorado y buscador en CI; la clave vieja sigue en el historial | CI |
| Autorización por fila y por rol | ❌ | Roles listos en la base (`role_user`); faltan middleware y políticas (fase 2) | |
| Bloquear manipulación de campos | ❌ | | |
| Proteger sesión y cookies | ❌ | | |
| Hashear contraseñas | 🟡 | El modelo `User` las guarda con hash (`'password' => 'hashed'`); falta el inicio de sesión nuevo | `SeederTest` |
| Parametrizar queries | 🟡 | El código nuevo usa Eloquent; el código de `legacy/` (que no se despliega) sigue concatenando | Semgrep en CI |
| Tokens CSRF en formularios | ❌ | Borrados por GET sin token | |
| Control de acceso en cada ruta | ❌ | | |
| Recuperación de cuenta segura | ❌ | Pregunta de seguridad en texto plano | |
| Errores sin detalles internos | 🟡 | Laravel con `APP_DEBUG=false` y `display_errors=Off` en Docker | `docker/php.ini` |
| Validar inputs | ❌ | | |
| Sanitizar contenido | 🟡 | Blade escapa por defecto en las vistas nuevas | |
| Restringir archivos | ➖ | La subida de foto está desactivada | |
| Forzar HTTPS | ❌ | | |
| Cabeceras de seguridad | ❌ | | |
| Rate limiting | ❌ | | |
| Protección contra bots | 🟡 | reCAPTCHA v3 en el login | |
| Escanear dependencias | ✅ | Dependabot (acciones, Composer, Docker) + `composer audit` en CI | `dependabot.yml`, `ci.yml` |
| Análisis de código | ✅ | Semgrep (`p/php`, `p/owasp-top-ten`) en cada PR, Larastan nivel 8 | `ci.yml` |
| Mínimo privilegio | 🟡 | CI con `contents: read`; la base aún se documenta con usuario propio, no `root` | `ci.yml` |
| Acciones fijadas por SHA | ✅ | `uses: accion@<sha> # vX` | `.github/workflows/` |
| Auditoría de acciones de administración | ❌ | | |

## Lo que se activa a mano

- Borrar o rotar la clave secreta de reCAPTCHA expuesta.
- GitHub → Settings → Code security: Secret scanning, Push protection, Dependabot alerts, Private vulnerability reporting.
- GitHub → Settings → Rules: rama principal protegida (PR obligatorio, CI en verde, sin force push).
- 2FA en GitHub y en cada proveedor.
