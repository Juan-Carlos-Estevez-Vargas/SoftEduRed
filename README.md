# SoftEduRed

**Notas y asistencia para colegios: docentes, acudientes y estudiantes en un solo lugar, desde cualquier dispositivo.**

![SoftEduRed: boletín por periodo en escritorio y registro de notas en el celular](.github/assets/social-preview.png)

[![CI](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/actions/workflows/ci.yml/badge.svg)](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Juan-Carlos-Estevez-Vargas/SoftEduRed?label=versi%C3%B3n)](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/releases)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/badge)](https://scorecard.dev/viewer/?uri=github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed)
![PHP 8.3 a 8.5](https://img.shields.io/badge/PHP-8.3%20%7C%208.4%20%7C%208.5-777bb4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
[![Licencia: MIT](https://img.shields.io/badge/licencia-MIT-blue)](LICENSE)

> **Versión 1.0.** SoftEduRed está reconstruido en Laravel 13 y listo para instalarse en
> colegios: cada uno pone sus datos, su escudo y su escala de notas desde la app. Los
> cambios de cada versión están en el [CHANGELOG](CHANGELOG.md). El código anterior está en
> [`legacy/`](legacy/README.md) solo como referencia.

## Contenido

- [Para quién es](#para-quién-es)
- [Capturas](#capturas)
- [Funcionalidades](#funcionalidades)
- [Tecnologías](#tecnologías)
- [Inicio rápido](#inicio-rápido)
- [Dónde se instala](#dónde-se-instala)
- [Configurar un colegio nuevo](#configurar-un-colegio-nuevo)
- [Comandos](#comandos)
- [Arquitectura](#arquitectura)
- [Seguridad](#seguridad)
- [Contribuir](#contribuir)
- [Licencia](#licencia)
- [Autor](#autor)

## Para quién es

| Rol | Qué hace en SoftEduRed |
| --- | --- |
| Administración | Configura el colegio, crea usuarios, cursos, asignaturas y periodos, y revisa la auditoría |
| Docentes | Toman asistencia y registran notas de sus asignaturas |
| Acudientes | Ven las notas, las faltas y el boletín de sus estudiantes |
| Estudiantes | Consultan sus notas, su asistencia y su boletín |

Cada persona solo ve lo que le corresponde, y un tutorial guiado le explica cada
pantalla la primera vez que entra.

## Capturas

Las capturas usan los datos de prueba de `php artisan migrate:fresh --seed`; ninguna
persona es real.

| Notas por periodo | Asistencia por fecha |
| --- | --- |
| ![Registro de notas de un curso, con la escala del colegio](docs/capturas/notas.png) | ![Toma de asistencia con faltas y justificaciones](docs/capturas/asistencia.png) |
| **Boletín imprimible** | **Configuración del colegio** |
| ![Boletín del primer periodo con promedio, resultados y observaciones](docs/capturas/boletin.png) | ![Datos de la institución, escudo y escala de notas](docs/capturas/institucion.png) |
| **Auditoría** | **Tutorial guiado** |
| ![Registro de quién hizo qué y cuándo, con filtros y exportación CSV](docs/capturas/auditoria.png) | ![Primer paso del tutorial sobre el panel](docs/capturas/tutorial.png) |
| **Modo oscuro automático** | **Inicio de sesión** |
| ![Boletín con el tema oscuro del sistema](docs/capturas/oscuro.png) | ![Pantalla de ingreso](docs/capturas/ingresar.png) |

En el celular el menú se recoge y las tablas se deslizan de lado:

![Panel, menú abierto y registro de notas en un celular](docs/capturas/movil.png)

## Funcionalidades

| Área | Para quién | Estado |
| --- | --- | --- |
| Catálogos: tipos de documento, géneros, parentescos, cursos y periodos | Administración | Listo |
| Asignaturas con su docente y sus cursos | Administración | Listo |
| Usuarios por rol; la persona crea su contraseña con un enlace por correo | Administración | Listo |
| Asistencia por asignatura y fecha, con faltas justificadas | Docentes | Listo |
| Notas de 0,0 a 5,0 por periodo; un periodo cerrado ya no se edita | Docentes | Listo |
| Ficha del estudiante y boletín imprimible por periodo | Acudientes, estudiantes, docentes | Listo |
| Registro de las acciones de administración | Administración | Listo |
| Política de datos (Ley 1581), términos y autorización con prueba | Todos | Listo |
| Mis datos: ver y descargar los datos propios | Todos | Listo |
| Configuración de la institución: nombre, NIT, contacto, escudo y escala de notas | Administración | Listo |
| Auditoría: consulta con filtros, exportación CSV y retención | Administración | Listo |
| Tutorial guiado en cada pantalla, según el rol | Todos | Listo |
| Inicio de sesión, roles y recuperación por correo | Todos | Listo |
| Panel con los estudiantes que le tocan a cada persona | Todos | Listo |

## Tecnologías

| Capa | Tecnología |
| --- | --- |
| Backend | PHP 8.5, Laravel 13 |
| Base de datos | MariaDB 11 (SQLite en memoria para las pruebas) |
| Pruebas y calidad | Pest, Larastan nivel 8, Pint, Semgrep |
| Protección contra bots | Cloudflare Turnstile |
| Entorno local | Docker Compose (app, MariaDB, Mailpit) |
| Despliegue | Caddy (HTTPS automático y balanceo), Redis, copias web escalables, worker y scheduler |

## Inicio rápido

Con Docker:

```bash
cp .env.example .env          # llena DB_PASSWORD y DB_ROOT_PASSWORD
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

La app queda en <http://localhost:8080> (ingreso en `/ingresar`) y los correos de prueba en
<http://localhost:8025>. `migrate --seed` crea el usuario `admin` e imprime su
contraseña (o usa `SEED_ADMIN_PASSWORD`).

Sin Docker necesitas PHP 8.3, 8.4 o 8.5 (las que soporta Laravel 13), Composer y MariaDB o MySQL:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Comandos

| Comando | Qué hace |
| --- | --- |
| `vendor/bin/pest` | Corre las pruebas |
| `vendor/bin/pint` | Da formato al código |
| `vendor/bin/phpstan analyse` | Revisa los tipos con Larastan |
| `php artisan migrate:fresh --seed` | Rehace la base con datos de prueba |
| `php artisan softedured:crear-admin usuario correo` | Crea la primera cuenta de administración de un colegio |
| `node scripts/check-secrets.mjs --history` | Busca claves en el repo y en el historial |

## Arquitectura

Diagramas de arquitectura, modelo de datos y CI en
[docs/DIAGRAMAS.md](docs/DIAGRAMAS.md). La razón para pasar a Laravel está en
[docs/adr/0001-migrar-a-laravel.md](docs/adr/0001-migrar-a-laravel.md), la de que cada colegio lo configure desde la app en [docs/adr/0003-producto-configurable-por-institucion.md](docs/adr/0003-producto-configurable-por-institucion.md) y la de los modos de despliegue en [docs/adr/0004-modos-de-despliegue-y-multiples-colegios.md](docs/adr/0004-modos-de-despliegue-y-multiples-colegios.md).

## Seguridad

- Contraseñas con hash, límite de intentos, Turnstile y recuperación por correo con token de un solo uso.
- Cada ruta exige sesión y rol; cada persona ve solo los estudiantes que le corresponden.
- Cabeceras de seguridad (CSP, HSTS, `X-Frame-Options`) y registro de auditoría de los accesos.
- Autorización de datos personales con prueba (Ley 1581 de 2012); detalles en [docs/LEGAL.md](docs/LEGAL.md).
- Contraseñas con Argon2id; teléfono, dirección y observaciones cifrados en la base; límites de peticiones por persona e IP.

Funciona desde celulares de 320 px hasta escritorio, se puede instalar en la pantalla de inicio y carga rápido. Detalles en [docs/RENDIMIENTO.md](docs/RENDIMIENTO.md).

Para producción mira [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md). El estado de cada punto está en [docs/SEGURIDAD_OWASP.md](docs/SEGURIDAD_OWASP.md).
Para reportar una vulnerabilidad, sigue la [política de seguridad](SECURITY.md).

## Dónde se instala

El mismo código funciona en la nube, en un servidor del colegio o en un solo equipo, con
`deploy/compose.yaml`; solo cambia la dirección del sitio. En la nube se escala con más
copias de la app (`--scale app=3`) detrás de Caddy, atiende varios colegios en una sola
instalación (cada uno en su subdominio, sin ver los datos de los demás) y puede empezar con servicios gratis
(Oracle Cloud Always Free, Cloudflare, R2 y Resend). Guía en
[docs/DESPLIEGUE.md](docs/DESPLIEGUE.md) y razones en el
[ADR 0004](docs/adr/0004-modos-de-despliegue-y-multiples-colegios.md).

## Configurar un colegio nuevo

1. Instala la app en el servidor del colegio con [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md).
2. Crea la primera cuenta: `php artisan softedured:crear-admin usuario correo@colegio.edu.co`.
   La persona recibe un enlace para crear su contraseña.
3. En **Institución** pon el nombre, NIT, correo para datos personales, escudo y escala de
   notas. Esos datos salen en el pie de página, la política de datos y los boletines.
4. En **Catálogos** crea los cursos y periodos; en **Asignaturas**, cada una con su docente.
5. En **Usuarios** crea a docentes, acudientes y estudiantes.

## Contribuir

Las ideas y correcciones son bienvenidas. Lee la [guía de contribución](CONTRIBUTING.md)
y el [código de conducta](CODE_OF_CONDUCT.md), y usa las plantillas de
[issues](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/issues/new/choose).

## Licencia

[MIT](LICENSE).

## Autor

Hecho por [Juan Carlos Estevez Vargas](https://github.com/Juan-Carlos-Estevez-Vargas).

[LinkedIn](https://linkedin.com/in/juan-carlos-estevez-vargas-4abb8b14a/) ·
[YouTube](https://www.youtube.com/channel/UCEUrVWPMTrXIWzn5CwnjYhQ) ·
[Instagram](https://instagram.com/juankestevez) ·
[CodePen](https://codepen.io/juan-carlos-estevez-vargas)
