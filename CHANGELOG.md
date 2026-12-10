# Cambios

Historial de SoftEduRed. Sigue [SemVer](https://semver.org/lang/es/) y
[Conventional Commits](https://www.conventionalcommits.org/es/). Las notas
completas de cada versión están en los
[releases](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/releases);
se publican con el flujo [Release](.github/workflows/release.yml).

## [Sin publicar]

### Novedades

- Flujo de Release con versión calculada desde los commits, y OpenSSF Scorecard.

## [1.0.0] - 2026-12-10

Primera versión reconstruida en Laravel 13, como producto que se instala en
varios colegios.

### Novedades

- Ingreso seguro con límite de intentos y Cloudflare Turnstile, recuperación por
  correo, roles por ruta y permisos por fila.
- Administración de usuarios, asignaturas, cursos, periodos y catálogos.
- Asistencia por fecha y notas por periodo con escala configurable; boletín
  imprimible con el escudo del colegio.
- Configuración de la institución desde la app y `softedured:crear-admin`.
- Auditoría con filtros, exportación CSV y retención.
- Ley 1581 de 2012: política, términos, autorización con prueba y descarga de
  los datos propios.
- Tutorial guiado en cada pantalla, según el rol.

### Seguridad

- Secretos fuera del repo y buscador de secretos en CI.
- CSP sin código en línea, HSTS, sesión cifrada e IP guardada con hash.
- Pest, Larastan nivel 8, Semgrep, `composer audit` y Dependabot en cada cambio.

[Sin publicar]: https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/releases/tag/v1.0.0
