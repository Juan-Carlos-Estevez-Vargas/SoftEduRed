# Seguridad

Estado de cada punto del plan general en SoftEduRed. Leyenda: ✅ cumplido · 🟡 parcial · ❌ pendiente · ➖ no aplica.
El diagnóstico completo y el plan por fases están en el
[plan de mejoramiento](https://claude.ai/artifact/EeLCfPuwAaP56i2qRRtduy).

| Punto | Estado | Cómo se cumple / qué falta | Prueba |
| --- | --- | --- | --- |
| Ocultar API keys | 🟡 | Claves de reCAPTCHA y base de datos en `.env`; falta rotar la clave expuesta | CI (`check-secrets`) |
| Eliminar secretos de git | 🟡 | `.env` ignorado y buscador en CI; la clave vieja sigue en el historial | CI |
| Autorización por fila y por rol | ❌ | Solo `utils/index.php` revisa la sesión | |
| Bloquear manipulación de campos | ❌ | | |
| Proteger sesión y cookies | ❌ | | |
| Hashear contraseñas | ❌ | Se guardan en texto plano | |
| Parametrizar queries | 🟡 | Los DAO nuevos usan PDO preparado; unas 20 consultas viejas concatenan | |
| Tokens CSRF en formularios | ❌ | Borrados por GET sin token | |
| Control de acceso en cada ruta | ❌ | | |
| Recuperación de cuenta segura | ❌ | Pregunta de seguridad en texto plano | |
| Errores sin detalles internos | 🟡 | La conexión ya no muestra el error de PDO; quedan `alert()` y errores tragados | |
| Validar inputs | ❌ | | |
| Sanitizar contenido | ❌ | Salida sin `htmlspecialchars` | |
| Restringir archivos | ➖ | La subida de foto está desactivada | |
| Forzar HTTPS | ❌ | | |
| Cabeceras de seguridad | ❌ | | |
| Rate limiting | ❌ | | |
| Protección contra bots | 🟡 | reCAPTCHA v3 en el login | |
| Escanear dependencias | 🟡 | Dependabot de acciones; Composer cuando exista `composer.json` | `dependabot.yml` |
| Análisis de código | ❌ | Semgrep llega con Composer (CodeQL no analiza PHP) | |
| Mínimo privilegio | 🟡 | CI con `contents: read`; la base aún se documenta con usuario propio, no `root` | `ci.yml` |
| Acciones fijadas por SHA | ✅ | `uses: accion@<sha> # vX` | `.github/workflows/` |
| Auditoría de acciones de administración | ❌ | | |

## Lo que se activa a mano

- Borrar o rotar la clave secreta de reCAPTCHA expuesta.
- GitHub → Settings → Code security: Secret scanning, Push protection, Dependabot alerts, Private vulnerability reporting.
- GitHub → Settings → Rules: rama principal protegida (PR obligatorio, CI en verde, sin force push).
- 2FA en GitHub y en cada proveedor.
