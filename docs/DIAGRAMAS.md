# Diagramas

## Arquitectura

```mermaid
flowchart TB
  N["Navegador<br/>(administración, docentes, acudientes, estudiantes)"] -->|HTTPS| MW["Middleware de Laravel<br/>sesión · CSRF · límite de intentos · rol"]
  MW --> C["Controladores y Form Requests"]
  C --> S["Servicios y políticas"]
  S --> M["Modelos Eloquent"]
  M --> DB[("MariaDB 11")]
  MW -.-> RD[("Redis<br/>sesiones · caché · cola")]
  S -.-> MAIL["Correo (SMTP / Mailpit en local)"]
```

## Inicio de sesión y permisos

```mermaid
sequenceDiagram
  actor P as Persona
  participant L as /ingresar
  participant T as Turnstile
  participant A as Laravel Auth
  participant DB as Base de datos
  P->>L: usuario o correo + contraseña (con token CSRF)
  L->>L: ¿más de 5 intentos en 1 min? → bloqueo
  L->>T: valida el token (si está configurado)
  T-->>L: ok / falla
  L->>A: attempt(usuario, contraseña, activo)
  A->>DB: busca y compara el hash
  A-->>L: ok
  L->>L: ¿tiene un rol activo? · ID de sesión nuevo
  L->>DB: audit_logs: auth.login
  L-->>P: /panel (solo los estudiantes que le tocan)
```

## Capas de seguridad

```mermaid
flowchart TB
  R["Petición"] --> H["HTTPS + HSTS"]
  H --> SH["Cabeceras: CSP, X-Frame-Options, nosniff"]
  SH --> RL["Límites: ingreso por cuenta e IP · app por persona · escrituras · descargas"]
  RL --> CS["Token CSRF"]
  CS --> AU["Sesión: auth, cuenta activa, AuthenticateSession"]
  AU --> CO["Autorización de datos vigente (EnsureConsent)"]
  CO --> RO["Rol de la ruta (middleware role:)"]
  RO --> PO["Política por fila (StudentPolicy, CourseSubjectPolicy, visibleTo)"]
  PO --> V["Validación en el servidor"]
  V --> ORM["Eloquent con parámetros"]
  ORM --> ENC["Cifrado en la base: teléfono, dirección, observaciones<br/>contraseñas con Argon2id"]
  ENC --> DB[("MariaDB (TLS)")]
  AU -.-> LOG["audit_logs (IP con HMAC)"]
```

## Modelo de datos

Casi todas las tablas llevan `school_id` (ver «Varios colegios»); aquí se omite
para que se lea mejor. Los roles son de toda la plataforma.

```mermaid
erDiagram
  schools ||--o{ users : "tiene"
  schools ||--o{ courses : "tiene"
  schools ||--o{ settings : "configura"
  document_types ||--o{ users : "identifica"
  genders |o--o{ users : ""
  users ||--o{ role_user : ""
  roles ||--o{ role_user : ""
  users ||--o| teachers : "es"
  users ||--o| attendants : "es"
  users ||--o| students : "es"
  relationships ||--o{ attendants : "parentesco"
  attendants ||--o{ students : "responde por"
  courses |o--o{ students : "matriculado en"
  teachers |o--o{ subjects : "dicta"
  courses ||--o{ course_subject : ""
  subjects ||--o{ course_subject : ""
  course_subject ||--o{ absences : ""
  students ||--o{ absences : "falta a"
  users |o--o{ absences : "registra"
  academic_periods ||--o{ grades : "agrupa"
  course_subject ||--o{ grades : ""
  students ||--o{ grades : "obtiene"
  users |o--o{ grades : "registra"
  users |o--o{ audit_logs : "hace"
  users ||--o{ consents : "acepta"
  settings {
    bigint school_id FK
    string key
    text value
  }
```

## Varios colegios

Cada petición se resuelve a un colegio antes que todo lo demás. Con
`TENANCY_MODE=single` siempre es el colegio por defecto; con `multi`, el del
subdominio o dominio propio.

```mermaid
flowchart TB
  R["Petición a sanjose.softedured.app"] --> RS["ResolveSchool<br/>dominio → colegio activo"]
  RS -- "no existe o inactivo" --> X["404"]
  RS --> CS["CurrentSchool = San José"]
  CS --> MW["Sesión · usuario · límites · rol"]
  MW --> Q["Consultas Eloquent"]
  Q --> SC["SchoolScope<br/>WHERE school_id = San José"]
  Q --> CR["Al crear: school_id = San José<br/>nunca se cambia después"]
  V["Validación exists / unique"] --> SR["SchoolRule<br/>solo filas del colegio"]
  C["Caddy (TLS bajo demanda)"] -- "¿doy certificado a este dominio?" --> T["/_tls/permitido"]
```

## Asistencia y notas

```mermaid
sequenceDiagram
  actor D as Docente
  participant R as /asistencia · /notas
  participant P as CourseSubjectPolicy
  participant DB as Base de datos
  D->>R: escoge su asignatura y el curso
  R->>P: ¿la dicta? (o es administración)
  P-->>R: sí / 403
  D->>R: fecha y faltas · o notas del periodo
  R->>R: valida: fecha no futura · nota 0,0–5,0 con un decimal · periodo abierto
  R->>R: descarta estudiantes que no son del curso
  R->>DB: guarda en una transacción (registrado por = docente de la sesión)
  R-->>D: resumen de lo guardado
```

## Administración de usuarios

```mermaid
sequenceDiagram
  actor A as Administración
  participant U as /admin/usuarios
  participant S as UserRegistrar
  participant DB as Base de datos
  participant M as Correo
  A->>U: datos de la persona + rol (sin contraseña)
  U->>S: valida y crea en una transacción
  S->>DB: usuario con contraseña aleatoria + rol + perfil (docente, acudiente o estudiante)
  S->>M: enlace para crear la contraseña
  U->>DB: audit_logs: admin.user.created
  Note over U: no deja desactivarse ni borrarse a sí mismo
```

## Autorización de datos personales

```mermaid
sequenceDiagram
  actor P as Persona
  participant M as EnsureConsent
  participant A as /autorizacion
  participant DB as Base de datos
  P->>M: cualquier página con sesión
  M->>DB: ¿aceptó la versión vigente de cada documento?
  alt falta alguno
    M-->>P: redirige a /autorizacion
    P->>A: marca las casillas (desmarcadas por defecto)
    A->>DB: consents: documento, versión, fecha, IP con hash
    A->>DB: audit_logs: legal.consent.accepted
    A-->>P: sigue a la página que pidió
  else todo aceptado
    M-->>P: deja pasar
  end
  Note over P,A: acudiente: también autoriza los datos de los menores a su cargo
```

## Instalación en un colegio nuevo

```mermaid
flowchart LR
  I["Instalar<br/>(Docker + migrate)"] --> C["CatalogSeeder<br/>tipos de documento, roles"]
  C --> A["softedured:crear-admin<br/>enlace para la contraseña"]
  A --> S["Institución<br/>nombre, NIT, correo, escudo, escala"]
  S --> K["Catálogos<br/>cursos y periodos"]
  K --> U["Usuarios y asignaturas"]
  U --> T["Docentes registran<br/>asistencia y notas"]
  T --> L["Tutorial guiado<br/>en cada pantalla"]
```

## Auditoría

```mermaid
flowchart LR
  E["Ingreso, cambios de administración,<br/>notas, asistencia, autorizaciones"] --> AL["AuditLogger<br/>IP con hash"]
  AL --> DB[("audit_logs")]
  DB --> V["/admin/auditoria<br/>filtros por acción, usuario y fecha"]
  V --> X["CSV sin fórmulas<br/>(la exportación también queda registrada)"]
  DB --> P["model:prune diario<br/>borra lo más viejo que AUDIT_RETENTION_DAYS"]
```

## Integración y despliegue

```mermaid
flowchart LR
  B["Rama"] --> PR["Pull request"]
  PR --> CI["CI: secretos · enlaces<br/>composer audit · Pint · Larastan<br/>Pest (cobertura ≥ 70 %)"]
  PR --> SG["Semgrep"]
  PR --> DK["Build de Docker<br/>y despliegue con 2 copias<br/>(sesión compartida)"]
  CI -- "verde" --> M["Squash merge"]
  SG -- "sin hallazgos" --> M
  DK -- "construye" --> M
  DB["Dependabot<br/>(acciones, Composer, Docker, Compose)<br/>solo versiones soportadas"] -. "PR de dependencias" .-> PR
  CI -- "verde y Dependabot<br/>menor o parche" --> AM["Auto-merge<br/>(squash, SHA probado)"]
  M --> SC["Scorecard<br/>puntaje del repo"]
  M --> R["Release (Run workflow)<br/>versión desde los commits<br/>tag vX.Y.Z + notas"]
  R --> D["Desplegar con deploy/compose.yaml<br/>nube · servidor del colegio · equipo local"]
```

## Despliegue y escalado

Un solo `deploy/compose.yaml` para los tres modos; cambia `SITE_ADDRESS`.
Detalles en el [ADR 0004](adr/0004-modos-de-despliegue-y-multiples-colegios.md).

```mermaid
flowchart LR
  U["Navegadores"] -->|HTTPS| CF["Cloudflare<br/>(opcional en la nube)"]
  CF --> CD["Caddy<br/>HTTPS automático · balanceo · /up"]
  U -. "red del colegio<br/>o localhost" .-> CD
  CD --> A1["app (web) 1"]
  CD --> A2["app (web) 2"]
  CD --> AN["app (web) N"]
  A1 & A2 & AN --> DB[("MariaDB")]
  A1 & A2 & AN --> R[("Redis<br/>sesiones · caché · cola<br/>límites de peticiones")]
  W["worker<br/>cola de trabajos"] --> R
  SC["scheduler<br/>tareas diarias, un solo servidor"] --> DB
  MG["migrate<br/>antes de arrancar"] --> DB
  A1 & A2 & AN -. "INSTITUTION_DISK=s3" .-> S3[("R2 / S3<br/>escudos")]
```
