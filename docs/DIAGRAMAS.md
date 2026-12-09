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
