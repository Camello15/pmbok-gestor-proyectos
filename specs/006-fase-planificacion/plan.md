# Plan de implementación: Fase de Planificación y líneas base (Spec 006)

**Rama:** `006-fase-planificacion` · **Responsable:** Cristina Feijo · **Spec:** `specs/006-fase-planificacion/spec.md`

## 1. Estrategia de entrega incremental (3 PRs)
Dada la amplitud de los 9 entregables de Planificación, la implementación se divide en tres entregas verificables contra `main`:
1. **PR 1 (Alcance y tiempo):** elección del enfoque de desarrollo (`predictivo`, `agil`, `hibrido`), EDT/WBS jerárquica o Backlog ágil según enfoque, actividades con dependencias fin-inicio (detección de ciclos DFS) e hitos, y diagrama de Gantt accesible (tabla HTML semántica con barras proporcionales CSS/SVG sin dependencias externas pesadas).
2. **PR 2 (Costo y líneas base):** presupuesto por partidas y mes (cálculo de BAC y curva `planned_value_by_month`), aprobación/congelamiento de la línea base (`baselines` versión `N`) y bloqueo de edición directa sobre alcance, cronograma y presupuesto una vez aprobada.
3. **PR 3 (Equipo, incertidumbre, comunicaciones y calidad):** miembros del equipo (`team_members` con `hourly_rate` para Spec 007), matriz RACI (validación exacta de 1 `A` por fila), registro de riesgos (`severity = probability * impact`), plan de comunicaciones vinculado a `Stakeholder` (Spec 004) y criterios de calidad.

## 2. Arquitectura y cumplimiento constitucional
- **Modelos MongoDB:** `ProjectPlan` (enfoque de desarrollo por proyecto), `WbsItem`, `BacklogItem`, `Activity`, `BudgetItem`, `Baseline`, `TeamMember`, `RaciAssignment`, `Risk`, `CommunicationItem`, `QualityCriterion`, todos referenciados por `project_id`.
- **Servicios de dominio:** `PlanningService` (y subservicios cohesivos si supera ~300 líneas) encapsula reglas de negocio, validación de grafos acíclicos (DAG), cálculo de BAC/PV mensual, congelamiento de líneas base, auditoría (`AuditService`) y autocompletado de entregables (`PhaseService`).
- **Aislamiento y solo lectura:** `ProjectPolicy::manage` en toda escritura; si existe línea base aprobada, las mutaciones sobre EDT/backlog, actividades y partidas presupuestarias lanzan `DomainException` indicando usar solicitudes de cambio (Spec 008), mientras riesgos, RACI y comunicaciones siguen editables.
- **Vista:** `resources/views/phases/planificacion.blade.php` organizada por secciones/pestañas accesibles (WCAG 2.2 AA).