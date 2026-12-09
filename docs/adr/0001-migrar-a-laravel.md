# 0001. Migrar a Laravel 13

- Fecha: 2026-12-09
- Estado: aceptada

## Contexto

El código en PHP sin framework no arrancaba (el esquema SQL no coincidía con
los DAO) y le faltaban las bases de seguridad: contraseñas con hash, consultas
parametrizadas en todas partes, CSRF, control de acceso por ruta, escape de la
salida y configuración por entorno.

## Decisión

Reconstruir la app sobre Laravel 13 con PHP 8.4 y MariaDB 11. El código viejo
pasa a `legacy/` como referencia y se borra módulo por módulo.

## Consecuencias

- CSRF, escape en Blade, migraciones, límite de intentos, políticas y pruebas
  vienen del framework y no se construyen a mano.
- Laravel 13 recibe arreglos de seguridad hasta el 17 de marzo de 2028; antes
  de esa fecha hay que pasar a la siguiente versión.
- Hay que reescribir las pantallas; la lógica de negocio del código viejo sirve
  de guía.
