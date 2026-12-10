# SoftEduRed

**Notas y asistencia para instituciones educativas: docentes, acudientes y estudiantes en un solo lugar.**

[![CI](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/actions/workflows/ci.yml/badge.svg)](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Juan-Carlos-Estevez-Vargas/SoftEduRed)](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/releases)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/badge)](https://scorecard.dev/viewer/?uri=github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed)
[![Licencia: MIT](https://img.shields.io/badge/licencia-MIT-blue)](LICENSE)

> **Versión 1.0.** SoftEduRed está reconstruido en Laravel 13 y listo para instalarse en
> colegios: cada uno pone sus datos, su escudo y su escala de notas desde la app. Los
> cambios de cada versión están en el [CHANGELOG](CHANGELOG.md). El código anterior está en
> [`legacy/`](legacy/README.md) solo como referencia.

## Contenido

- [Funcionalidades](#funcionalidades)
- [Tecnologías](#tecnologías)
- [Inicio rápido](#inicio-rápido)
- [Comandos](#comandos)
- [Arquitectura](#arquitectura)
- [Seguridad](#seguridad)
- [Licencia](#licencia)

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
| Backend | PHP 8.4, Laravel 13 |
| Base de datos | MariaDB 11 (SQLite en memoria para las pruebas) |
| Pruebas y calidad | Pest, Larastan nivel 8, Pint, Semgrep |
| Protección contra bots | Cloudflare Turnstile |
| Entorno local | Docker Compose (app, MariaDB, Mailpit) |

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
[docs/adr/0001-migrar-a-laravel.md](docs/adr/0001-migrar-a-laravel.md) y la de que cada colegio lo configure desde la app en [docs/adr/0003-producto-configurable-por-institucion.md](docs/adr/0003-producto-configurable-por-institucion.md).

## Seguridad

- Contraseñas con hash, límite de intentos, Turnstile y recuperación por correo con token de un solo uso.
- Cada ruta exige sesión y rol; cada persona ve solo los estudiantes que le corresponden.
- Cabeceras de seguridad (CSP, HSTS, `X-Frame-Options`) y registro de auditoría de los accesos.
- Autorización de datos personales con prueba (Ley 1581 de 2012); detalles en [docs/LEGAL.md](docs/LEGAL.md).
- Contraseñas con Argon2id; teléfono, dirección y observaciones cifrados en la base; límites de peticiones por persona e IP.

Funciona desde celulares de 320 px hasta escritorio, se puede instalar en la pantalla de inicio y carga rápido. Detalles en [docs/RENDIMIENTO.md](docs/RENDIMIENTO.md).

Para producción mira [docs/DESPLIEGUE.md](docs/DESPLIEGUE.md). El estado de cada punto está en [docs/SEGURIDAD_OWASP.md](docs/SEGURIDAD_OWASP.md).
Para reportar una vulnerabilidad, sigue la [política de seguridad](SECURITY.md).

## Licencia

[MIT](LICENSE).

# Mis redes sociales

 <a href="https://www.youtube.com/channel/UCEUrVWPMTrXIWzn5CwnjYhQ" target="blank"><img align="center" src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/youtube.svg" alt="uceurvwpmtrxiwzn5cwnjyhq" height="30" width="40" /></a> 
<a href="https://instagram.com/juankestevez" target="blank"><img align="center" src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/instagram.svg" alt="juankestevez" height="30" width="40" /></a>
 <a href="https://linkedin.com/in/juan-carlos-estevez-vargas-4abb8b14a/" target="blank"><img align="center" src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/linked-in-alt.svg" alt="juan-carlos-estevez-vargas-4abb8b14a/" height="30" width="40" /></a> 
 <a href="https://codepen.io/juan-carlos-estevez-vargas" target="blank"><img align="center" src="https://raw.githubusercontent.com/rahuldkjain/github-profile-readme-generator/master/src/images/icons/Social/codepen.svg" alt="juan-carlos-estevez-vargas" height="30" width="40" /></a>
