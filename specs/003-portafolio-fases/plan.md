# Plan de implementación: Portafolio de proyectos y motor de fases

**Rama:** `003-portafolio-fases` · **Spec:** [spec.md](spec.md)

## Enfoque
| Pieza | Archivo |
|---|---|
| Enums | `App\Enums\Phase` (orden, `next()`, `isLast()`), `ProjectStatus`, `PerformanceDomain` |
| Modelos | `Project` (subdocumentos embebidos), `PhaseTemplate` |
| Servicios | `ProjectService` (alta y edición), `PhaseService` (entregables, solicitud, aprobación, progreso) |
| Autorización | `ProjectPolicy`: `view`, `create`, `update`, `manage`, `requestAdvance`, `decideAdvance` + `scopeVisibleTo()` |
| Validación | `ProjectRequest`, `PhaseTemplateRequest`, `PhaseDecisionRequest` |
| Controladores | `ProjectController`, `ProjectDeliverableController`, `PhaseTransitionController`, `Admin\PhaseTemplateController` |
| Vistas | `projects/*`, `components/phase-stepper`, `admin/phase-templates/index` |
| Catálogo | `PhaseTemplateSeeder::CATALOG` (23 entregables en 5 fases, dominios PMBOK 7) |
| Demo | `DemoSeeder`: 1 PMO, 3 gerentes y 5 proyectos, uno en cada fase, con historial real de aprobaciones |

## Decisiones
1. **Entregables y transiciones embebidos en el proyecto** (ver data-model.md): se leen siempre junto con el proyecto, son pocos (menos de 50) y así el cambio de fase es una sola escritura atómica del documento.
2. **Plantilla copiada en el alta** (snapshot): la historia de cada proyecto no cambia si la PMO edita la plantilla.
3. **Marca `auto`:** mientras una spec de fase no exista, su entregable se marca a mano (la demo puede recorrer todas las fases); cuando la spec lo implementa, pone `auto => true` en el seeder y lo completa desde su pantalla.
4. **Punto de extensión de la vista:** `projects/show.blade.php` incluye `resources/views/phases/{fase}.blade.php` si existe. Cada spec de fase crea su vista allí.

## Comprobación de la constitución
| Principio | Cómo |
|---|---|
| I PMBOK 7 | 5 fases en orden; cada entregable lleva su dominio de desempeño; aprobación obligatoria |
| II Aislamiento | `scopeVisibleTo` + `ProjectPolicy`; `ProjectPortfolioTest` cubre los 403 |
| III Trazabilidad | `proyecto.*`, `entregable.*`, `fase.*` y `plantilla.*` auditados |
| IV Test-first | `PhaseServiceTest` (12 casos), `ProjectPolicyTest`, `PhaseFlowTest`, `ProjectPortfolioTest` |
| VI UX | Indicador de progreso, "Falta para avanzar", confirmación antes de solicitar, estados vacíos |

## Contratos
- [contracts/phase-service.md](contracts/phase-service.md): API PHP para las specs 004-009.
- [contracts/routes.md](contracts/routes.md): rutas HTTP.
