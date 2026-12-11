# Dispositivos y velocidad

SoftEduRed se usa en el celular del acudiente, en la tableta del docente y en
el computador de la secretaría. Estas son las reglas y cómo se revisan.

## Todos los dispositivos

| Punto | Cómo | Dónde |
| --- | --- | --- |
| Desde 320 px de ancho | Ninguna pantalla se sale del ancho; las tablas se desplazan dentro de su recuadro (con teclado también) | `public/css/app.css`, prueba con Playwright |
| Menú en celular | Botón "Menú" que despliega las secciones; sin JavaScript el menú se ve completo | `public/js/app.js` |
| Pantallas táctiles | Botones y campos de al menos 44 px | `@media (pointer: coarse)` |
| Formularios | Una columna en celular; los campos nunca superan el ancho | `.rejilla` |
| Modo oscuro | Sigue la preferencia del sistema | `prefers-color-scheme` |
| Instalable | Manifiesto e íconos: se puede agregar a la pantalla de inicio | `public/manifest.webmanifest` |
| Impresión | El boletín se imprime sin menú ni botones | `@media print` |

Revisión hecha el 2026-12-10 con Playwright en 320, 375, 768 y 1280 px, y en
iPhone SE, Pixel 7 e iPad Mini, sobre 14 pantallas: ninguna se sale del ancho y
el menú se abre y se cierra.

## Velocidad

| Punto | Cómo |
| --- | --- |
| Código PHP precompilado | OPcache en la imagen, sin revisar archivos (la imagen se reconstruye en cada versión) |
| Cachés de Laravel | `php artisan optimize` al arrancar el contenedor en producción (configuración, rutas, vistas y eventos) |
| Archivos estáticos | CSS, JS e íconos con `?v=fecha` y caché de un año (`immutable`) |
| Compresión | `mod_deflate` para HTML, CSS, JS, JSON y CSV |
| Sin dependencias pesadas | Sin frameworks de JavaScript ni fuentes externas: un CSS y dos scripts pequeños |
| Consultas | Fuera de producción, una consulta N+1 rompe las pruebas (`preventLazyLoading`); los roles se leen una vez por petición; índices en las búsquedas frecuentes |
| Listas largas | Paginadas (20 a 50 por página) y exportaciones por bloques |

Con los datos de ejemplo, cada pantalla responde en menos de 50 ms en el
servidor de desarrollo.

## Antes de cada versión

- Abrir las pantallas nuevas a 320 px y con teclado.
- Lighthouse en móvil: rendimiento ≥ 90 y accesibilidad ≥ 95.
