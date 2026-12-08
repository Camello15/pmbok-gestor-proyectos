# Arquitectura y decisiones arquitectónicas

## Vista general
```mermaid
flowchart TB
  U[Navegador<br/>Superadmin / Gerente] -->|HTTP| R[Rutas web.php<br/>middleware auth, role, métricas]
  subgraph Laravel 12 MVC
    R --> C[Controllers delgados]
    C --> FR[Form Requests<br/>validación]
    C --> P[Policies<br/>aislamiento por proyecto]
    C --> S[Services<br/>Project, Phase, User, Audit, Metrics…]
    S --> M[Modelos Eloquent<br/>laravel-mongodb]
    C --> V[Vistas Blade + Tailwind]
  end
  M --> DB[(MongoDB 7)]
  S --> A[(audit_logs)]
  PR[Prometheus] -->|/metrics| R
  G[Grafana] --> PR
  GH[GitHub Actions<br/>Pint · Larastan · PHPUnit · SonarQube · k6] -.-> Laravel 12 MVC
```

## Registro de decisiones (ADR)

### ADR-001 · Laravel 12 con MVC "simple"
- **Contexto:** equipo de 3 estudiantes, 12 specs, plazo académico, prompt.md §6 exige Laravel MVC.
- **Decisión:** MVC clásico con cuatro piezas por funcionalidad: **Controller delgado** (orquesta) → **Form Request** (valida) → **Policy** (autoriza) → **Service** (reglas de negocio). Sin repositorios, CQRS ni microservicios.
- **Por qué:** cada pieza tiene un lugar fijo, así los tres integrantes escriben código homogéneo y el que revisa sabe dónde buscar. Los Services se prueban sin HTTP (cobertura ≥ 80 % exigida en la constitución).
- **Consecuencias:** monolito desplegable como un solo contenedor. Si el sistema creciera, los Services serían la frontera natural para extraer módulos.

### ADR-002 · MongoDB como base de datos
- **Contexto:** exigido por prompt.md §6. Los proyectos tienen estructuras variables por enfoque (predictivo, ágil o híbrido).
- **Decisión:** `mongodb/laravel-mongodb` 5.x. **Embebemos** lo pequeño que siempre se lee con el proyecto (entregables, pasos de fase, historial de fases) y **referenciamos** lo que crece o tiene ciclo de vida propio (auditoría, artefactos de cada fase, horas, tareas).
- **Por qué:** el cambio de fase es una única escritura atómica de un documento (no hacen falta transacciones). Los artefactos grandes en colecciones aparte evitan el límite de 16 MB y permiten índices propios.
- **Consecuencias:** sin claves foráneas; la integridad la garantizan los Services y los tests. Sesiones, caché y tokens de contraseña en ficheros o caché (no hay tablas SQL).

### ADR-003 · Puertas de fase (phase gates) con aprobación de la PMO
- **Decisión:** el gerente completa los entregables obligatorios y *solicita*; el Superadmin *aprueba o rechaza* con comentario. El motor (`PhaseService`) es genérico y las specs de fase solo llaman a `completeDeliverable()`.
- **Por qué:** cumple el "flujo estricto" de prompt.md §3, separa funciones (nadie aprueba su propio trabajo) y desacopla las 5 fases del motor.

### ADR-004 · CMI como servicio de cálculo y no como datos guardados
- **Decisión (specs 005 y 010):** los KPIs se calculan en un `ScorecardService` a partir de los datos operativos; solo se guardan **instantáneas** periódicas para las tendencias. Las 4 perspectivas del Balanced Scorecard se mapean a los dominios de desempeño del PMBOK 7 (Financiera ↔ Medición; Cliente ↔ Interesados y Entrega; Procesos ↔ Trabajo del proyecto, Planificación e Incertidumbre; Aprendizaje ↔ Equipo).
- **Por qué:** una sola fuente de verdad: lo que se ve en el CMI, en la exportación y en Grafana sale del mismo servicio.

### ADR-005 · Calidad y observabilidad integradas en el PR
- **Decisión:** el pipeline de cada PR ejecuta análisis estático, tests, SonarQube (Quality Gate bloqueante) y una prueba de carga con Prometheus y Grafana, y lo resume en un comentario fijo.
- **Por qué:** el revisor decide con datos (cobertura, deuda técnica, latencia p95) sin descargar nada. El monitoreo de rendimiento se adelanta al merge, no se descubre en producción.
- **Detalle técnico:** métricas con `promphp/prometheus_client_php` sobre APCu en un único proceso; etiquetas por patrón de ruta para limitar la cardinalidad.

## Modelo de datos
- Specs 002: [`specs/002-usuarios-roles/data-model.md`](../specs/002-usuarios-roles/data-model.md)
- Spec 003: [`specs/003-portafolio-fases/data-model.md`](../specs/003-portafolio-fases/data-model.md)
- Specs 004-010: cada una añade su `data-model.md` en el plan.

### Inventario MongoDB observado (Specs 001–011)

MongoDB usa colecciones por modelo, con `project_id` como clave de alcance en los artefactos de proyecto. La integridad entre documentos y autorización se implementa en Services/Policies, no mediante foreign keys. El mapa refleja los modelos actuales del repositorio; no sustituye los contratos de cada Spec.

```mermaid
erDiagram
  USERS ||--o{ PROJECTS : manager_id
  PROJECTS ||--o{ AUDIT_LOGS : project_id
  PROJECTS ||--o{ PROJECT_CHARTERS : project_id
  PROJECTS ||--o{ STAKEHOLDERS : project_id
  PROJECTS ||--o{ PROJECT_PLANS : project_id
  PROJECTS ||--o{ WBS_ITEMS : project_id
  PROJECTS ||--o{ BACKLOG_ITEMS : project_id
  PROJECTS ||--o{ ACTIVITIES : project_id
  PROJECTS ||--o{ BUDGET_ITEMS : project_id
  PROJECTS ||--o{ BASELINES : project_id
  PROJECTS ||--o{ TASKS : project_id
  TASKS ||--o{ TASK_PROGRESS_LOG : task_id
  PROJECTS ||--o{ TEAM_MEMBERS : project_id
  PROJECTS ||--o{ TIME_ENTRIES : project_id
  PROJECTS ||--o{ DIRECT_COSTS : project_id
  PROJECTS ||--o{ INCIDENTS : project_id
  PROJECTS ||--o{ CLIENT_DELIVERABLES : project_id
  PROJECTS ||--o{ EVM_SNAPSHOTS : project_id
  PROJECTS ||--o{ CHANGE_REQUESTS : project_id
  PROJECTS ||--o{ RISKS : project_id
  PROJECTS ||--o{ LESSONS_LEARNED : project_id
  PROJECTS ||--o{ KPI_SNAPSHOTS : project_id
  PROJECTS ||--o{ SPONSOR_SURVEYS : project_id
  PROJECTS ||--o{ TRAININGS : project_id
  PROJECTS ||--o{ TEAM_CHANGES : project_id
  PROJECTS ||--o| PROJECT_CLOSURES : project_id
  PROJECTS ||--o{ CONSOLIDATED_LESSONS : project_id
```

| Dominio/colección | Modelo(s) y forma de persistencia | Referencia del contrato |
|---|---|---|
| Identidad y gobierno | `users`, `audit_logs`, `phase_templates`; `projects` contiene embebidos `deliverables`, `transitions` y `phase_history`. | Specs 002–003; `app/Models/User.php`, `AuditLog.php`, `PhaseTemplate.php`, `Project.php`. |
| Inicio | `project_charters`, `stakeholders`, cada documento referencia `project_id`. | Spec 004 `data-model.md`; modelos correspondientes. |
| Planificación | `project_plans`, `wbs_items`, `backlog_items`, `activities`, `budget_items`, `team_members`, `baselines`. La línea base versionada guarda snapshots de alcance/actividades y el valor planificado mensual. | Spec 006 `data-model.md`; modelos de `app/Models/`. |
| Ejecución | `tasks`, `task_progress_log`, `time_entries`, `direct_costs`, `incidents`, `client_deliverables`; tareas pueden referenciar `activity_id`; costos y horas relacionan tarea/miembro según cada modelo. | Spec 007 `data-model.md`; modelos de `app/Models/`. |
| Seguimiento y control | `evm_snapshots`, `change_requests`, `risks`, `lessons_learned`, asociados al proyecto. Snapshot EVM conserva baseline, corte e indicadores de origen. | Spec 008 `spec.md`/`research.md`; `EvmSnapshot.php`, `ChangeRequest.php`, `Risk.php`, `LessonLearned.php`. |
| Medición CMI | `kpi_definitions` global; `kpi_snapshots`, `sponsor_surveys`, `trainings` y `team_changes` asociados al proyecto. | Spec 010 `spec.md`/`research.md`; `KpiDefinition.php`, `KpiSnapshot.php`, `SponsorSurvey.php`, `Training.php`, `TeamChange.php`. |
| Cierre | `project_closures` guarda aceptación, informe final y estado/aprobación; `consolidated_lessons` guarda lecciones consolidadas. | Spec 009 `data-model.md`; `ProjectClosure.php`, `ConsolidatedLesson.php`, `ClosureService.php`. |

Los índices MongoDB existentes se declaran en `database/migrations/*_create_*_indexes.php`; las claves de proyecto/semana e idempotencia se describen en la documentación de Spec 008/010. Para campos y reglas completas de los dominios 004, 006 y 007, prevalecen los respectivos `data-model.md`.
