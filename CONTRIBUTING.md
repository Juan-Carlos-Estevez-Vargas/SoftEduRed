# Guía de contribución

¡Gracias por querer mejorar SoftEduRed! Los cambios grandes conviene
conversarlos primero en un issue. Al participar aceptas el
[código de conducta](CODE_OF_CONDUCT.md).

## Contenido

- [Antes de empezar](#antes-de-empezar)
- [Preparar el entorno](#preparar-el-entorno)
- [Flujo de trabajo](#flujo-de-trabajo)
- [Revisiones antes de abrir el PR](#revisiones-antes-de-abrir-el-pr)
- [Mensajes de commit](#mensajes-de-commit)
- [Autoría de los commits](#autoría-de-los-commits)
- [Cómo está organizado el código](#cómo-está-organizado-el-código)
- [Reglas que no se negocian](#reglas-que-no-se-negocian)

## Antes de empezar

- Busca en los [issues](https://github.com/Juan-Carlos-Estevez-Vargas/SoftEduRed/issues)
  para no duplicar, y usa la plantilla de error o de mejora.
- Las vulnerabilidades **no** van en issues: sigue la
  [política de seguridad](SECURITY.md).
- SoftEduRed es un producto para muchos colegios. Lo que cambie de un colegio a
  otro (nombre, escudo, escala de notas, textos legales) se configura desde la
  app o con variables de entorno, nunca escrito en el código. Ver el
  [ADR 0003](docs/adr/0003-producto-configurable-por-institucion.md).

## Preparar el entorno

Con Docker (recomendado):

```bash
cp .env.example .env          # llena DB_PASSWORD y DB_ROOT_PASSWORD
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Sin Docker necesitas PHP 8.3, 8.4 o 8.5 y Composer; para probar rápido basta
SQLite:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
DB_CONNECTION=sqlite php artisan migrate --seed
php artisan serve
```

`migrate --seed` crea datos de prueba y el usuario `admin`; la contraseña se
imprime en la consola (o usa `SEED_ADMIN_PASSWORD`). Los datos de prueba nunca
se crean en producción.

## Flujo de trabajo

1. Crea una rama corta desde `master`: `feat/...`, `fix/...`, `docs/...`.
2. Haz cambios pequeños y enfocados. Cada error corregido trae su prueba.
3. Corre las [revisiones](#revisiones-antes-de-abrir-el-pr) en local.
4. En el mismo PR actualiza los diagramas afectados
   ([docs/DIAGRAMAS.md](docs/DIAGRAMAS.md)), el README y, si cambia la
   seguridad, [docs/SEGURIDAD_OWASP.md](docs/SEGURIDAD_OWASP.md). Si es una
   decisión importante, agrega su ADR en [docs/adr/](docs/adr/).
5. Si cambia la interfaz, pon capturas de escritorio y de celular en el PR. Si
   cambia una pantalla que sale en el README, actualiza su captura en
   [docs/capturas/](docs/capturas/).
6. Abre el PR, completa la plantilla y espera CI en verde.
7. Se fusiona con **squash merge**: un commit limpio por PR. La rama se borra
   al fusionar.

Los PR de Dependabot con versiones menores o parches se fusionan solos cuando
CI pasa ([dependabot-auto-merge.yml](.github/workflows/dependabot-auto-merge.yml)).
Las versiones mayores y las imágenes de Docker esperan una revisión a mano.

## Revisiones antes de abrir el PR

CI corre lo mismo; si pasa en local, casi siempre pasa allá.

| Comando | Qué revisa |
| --- | --- |
| `vendor/bin/pest` | Pruebas (unitarias y de funcionalidades) |
| `vendor/bin/phpstan analyse` | Tipos con Larastan nivel 8 |
| `vendor/bin/pint --test` | Formato del código |
| `composer audit` | Dependencias con fallas conocidas |
| `node scripts/check-secrets.mjs` | Claves o contraseñas en los archivos |
| `node scripts/check-links.mjs` | Enlaces rotos en la documentación |

## Mensajes de commit

[Conventional Commits](https://www.conventionalcommits.org/es/):
`<tipo>(<ámbito opcional>): <descripción en minúsculas>`.

| Tipo | Cuándo | Efecto en la versión |
| --- | --- | --- |
| `feat` | Funcionalidad nueva | Sube la versión menor |
| `fix` | Corrección de un error | Sube el parche |
| `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore` | Lo demás | Sube el parche |
| `feat!` o `BREAKING CHANGE:` | Cambio incompatible | Sube la versión mayor |

La versión y las notas del release se calculan solas desde estos mensajes (ver
[CHANGELOG.md](CHANGELOG.md)).

## Autoría de los commits

- Todo commit va a nombre de quien lo hizo, con su correo `noreply` de GitHub.
- La coautoría de una IA o de otra persona (`Co-Authored-By:`) **no va en
  todos los commits**: solo cuando esa persona o herramienta escribió una parte
  importante del cambio, por ejemplo una funcionalidad o una corrección con su
  prueba.
- No llevan coautoría los cambios pequeños o mecánicos: configuración,
  versiones de dependencias, formato, textos y documentación corta.

## Cómo está organizado el código

| Carpeta | Qué hay |
| --- | --- |
| `app/Http/Controllers` | Controladores delgados: validan, autorizan y delegan |
| `app/Http/Requests` | Validación de los formularios más grandes (inicio de sesión y recuperación) |
| `app/Policies` | Quién puede ver o cambiar cada registro |
| `app/Http/Middleware` | Roles, autorización de datos (Ley 1581) y cabeceras de seguridad |
| `app/Models` | Modelos Eloquent; los datos delicados usan el cast `encrypted` |
| `app/Support` | Servicios compartidos, como la configuración de la institución |
| `database/migrations` | Cambios de la base, uno por archivo y con fecha |
| `resources/views` | Vistas Blade, sin JavaScript ni estilos en línea |
| `public/js`, `public/css` | JavaScript y CSS propios (la CSP no permite código en línea) |
| `tests/` | Pruebas con Pest |
| `legacy/` | El código anterior, solo como referencia; no se modifica |

## Reglas que no se negocian

- Nada de claves ni datos personales en el repo: van en `.env` (ignorado) o en
  los secretos del servidor. CI revisa también el historial.
- Nunca uses datos reales de estudiantes en issues, PR, pruebas ni capturas.
- Toda entrada se valida en el servidor (`$request->validate()` o un Form
  Request), y las consultas
  van por Eloquent o con parámetros; nunca SQL concatenado.
- Cada ruta nueva lleva su middleware de rol y su policy, con una prueba que
  confirme que otro rol recibe 403.
- Cada cambio de base de datos es una migración nueva, con fecha posterior a
  las ya fusionadas.
- Nada de `<script>` ni `style=""` en las vistas: el JavaScript va en
  `public/js` y los estilos en `public/css`.
- Interfaz accesible y para celular: etiquetas en los campos, foco visible,
  botones de al menos 44 px, tablas dentro de `.tabla` y nada que dependa solo
  del color. Debe verse bien desde 320 px de ancho.
- Nunca se salta ni se desactiva una prueba para que CI quede en verde.
