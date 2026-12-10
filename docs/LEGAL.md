# Legal y privacidad

SoftEduRed guarda datos personales de estudiantes (muchos menores de edad),
acudientes y docentes, así que aplica la Ley 1581 de 2012 y el Decreto 1377
de 2013 (compilado en el Decreto 1074 de 2015). No hay cobros.

| Punto | Estado | Dónde |
| --- | --- | --- |
| Política de tratamiento de datos (Ley 1581 de 2012) | ✅ | `/privacidad` ([vista](../resources/views/legal/privacy.blade.php)); enlazada en el pie de todas las páginas |
| Responsable con correo de contacto | ✅ | Cada institución lo pone en Administración → Institución (tabla `settings`) |
| Términos de uso y cierre de cuenta | ✅ | `/terminos` ([vista](../resources/views/legal/terms.blade.php)) |
| Consentimiento con prueba (casilla desmarcada, fecha y versión guardadas) | ✅ | `/autorizacion`; tabla `consents` con persona, documento, versión, fecha, IP con hash y navegador |
| Autorización para datos de menores | ✅ | El acudiente la da como representante legal (documento `minors`) |
| Nueva aceptación al cambiar la política | ✅ | Subir `privacy_version` o `terms_version` en `config/legal.php` |
| Derecho de acceso | ✅ | `/mis-datos`: ver y descargar los datos propios en JSON |
| Corrección, supresión y revocación | 🟡 | Por correo al responsable; la administración edita o borra la cuenta. No hay botón propio |
| Cookies y banner | ➖ | Solo cookies necesarias (sesión y CSRF): no se necesita banner |
| Cobros claros y reembolsos | ➖ | No hay cobros |
| Texto alternativo en imágenes | ✅ | El único `img` es el escudo, con `alt`; lo revisa `InstitutionTest` |
| Licencias de dependencias | ✅ | MIT, BSD y Apache 2.0, compatibles con MIT; `nette/*` tiene doble licencia y se usa como BSD (`composer licenses --no-dev`) |

## Servicios externos que reciben datos

| Servicio | Qué recibe | Para qué |
| --- | --- | --- |
| Cloudflare Turnstile | IP y datos del navegador, solo en el inicio de sesión y la recuperación | Frenar bots |
| Proveedor de correo (SMTP) | Correo y nombre de la persona | Enviar los enlaces para crear o recuperar la contraseña |
| Servidor de la institución | Todos los datos | Alojar la app y la base de datos |

El registro de auditoría guarda la IP solo con hash y se borra pasados
`AUDIT_RETENTION_DAYS` días (2 años por defecto).

## Antes de publicar

SoftEduRed es un producto que se instala en varios colegios. En cada
instalación:

- La institución pone sus datos en Administración → Institución (nombre, NIT,
  correo para datos personales, dirección, teléfono y ciudad).
- Que la institución revise el texto de la política y los términos con su
  área jurídica, y ajuste el tiempo de conservación a su tabla de retención.
- Si la institución tiene más de 100.000 UVT en activos, inscribir la base en
  el Registro Nacional de Bases de Datos de la SIC.

## Prueba del consentimiento

```sql
SELECT u.username, c.document, c.version, c.accepted_at
FROM consents c JOIN users u ON u.id = c.user_id
WHERE u.username = 'usuario';
```

La IP se guarda solo como HMAC con la `APP_KEY`: sirve para comparar, no para
recuperar la dirección.
