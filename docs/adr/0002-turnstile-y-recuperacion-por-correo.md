# 0002. Turnstile y recuperación por correo

- Fecha: 2026-12-09
- Estado: aceptada

## Contexto

El sistema anterior usaba reCAPTCHA v3 (con la clave secreta publicada en el
repo) y recuperaba la contraseña con una pregunta de seguridad guardada en
texto plano, sin límite de intentos.

## Decisión

- Cloudflare Turnstile en el ingreso y en la recuperación, validado en el
  servidor. Si la validación no responde, se niega el acceso (falla cerrado).
- Recuperación con el broker de Laravel: enlace por correo con token de un
  solo uso que vence en 60 minutos. La respuesta es la misma exista o no el
  correo, para no revelar qué cuentas existen.
- Se eliminan las preguntas de seguridad.

## Consecuencias

- Hace falta un SMTP en producción y las claves de Turnstile.
- Sin `TURNSTILE_SECRET_KEY` (local y pruebas) no se exige el reto.
