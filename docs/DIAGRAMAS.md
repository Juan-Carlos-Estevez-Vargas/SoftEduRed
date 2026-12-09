# Diagramas

## Arquitectura

```mermaid
flowchart TB
  N["Navegador<br/>(administración, docentes, acudientes, estudiantes)"] -->|HTTPS| MW["Middleware de Laravel<br/>sesión · CSRF · límite de intentos · rol"]
  MW --> C["Controladores y Form Requests"]
  C --> S["Servicios y políticas"]
  S --> M["Modelos Eloquent"]
  M --> DB[("MariaDB 11")]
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
  SH --> RL["Límite de intentos por IP y por cuenta"]
  RL --> CS["Token CSRF"]
  CS --> AU["Sesión: auth, cuenta activa, AuthenticateSession"]
  AU --> RO["Rol de la ruta (middleware role:)"]
  RO --> PO["Política por fila (StudentPolicy, visibleTo)"]
  PO --> V["Validación en el servidor"]
  V --> ORM["Eloquent con parámetros"]
  ORM --> DB[("MariaDB")]
  AU -.-> LOG["audit_logs"]
```

## Modelo de datos

```mermaid
erDiagram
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
  users |o--o{ audit_logs : "hace"
```

## Integración y despliegue

```mermaid
flowchart LR
  B["Rama"] --> PR["Pull request"]
  PR --> CI["CI: secretos · enlaces<br/>composer audit · Pint · Larastan<br/>Pest (cobertura ≥ 70 %)"]
  PR --> SG["Semgrep"]
  PR --> DK["Build de Docker"]
  CI -- "verde" --> M["Squash merge"]
  SG -- "sin hallazgos" --> M
  DK -- "construye" --> M
  DB["Dependabot<br/>(acciones, Composer, Docker)"] -. "PR de dependencias" .-> PR
```
