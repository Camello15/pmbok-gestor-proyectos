# Tareas: spec 003 · Portafolio de proyectos y motor de fases

## Fase 1 · Base
- [X] T001 Enums `Phase`, `ProjectStatus`, `PerformanceDomain`
- [X] T002 [P] Modelos `Project` (scope `visibleTo`, helpers de entregables) y `PhaseTemplate`
- [X] T003 [P] `PhaseTemplateSeeder` con el catálogo PMBOK 7 y `ProjectFactory`
- [X] T004 Índices de `projects` y `phase_templates`

## Fase 2 · Historia 1 y 2 · Alta y portafolio (P1)
- [X] T005 [US1][US2] Tests `ProjectPolicyTest` y `ProjectPortfolioTest` (aislamiento) — escritos antes
- [X] T006 [US1] `ProjectService` (alta con snapshot de plantilla, edición con auditoría de diferencias)
- [X] T007 [US1] `ProjectPolicy` y `ProjectRequest`
- [X] T008 [US1][US2] `ProjectController` y vistas index (filtros) / create / edit / _form

## Fase 3 · Historia 3 y 4 · Motor de fases (P1)
- [X] T009 [US3] Tests `PhaseServiceTest` (12 casos) y `PhaseFlowTest` — escritos antes
- [X] T010 [US3] `PhaseService`: completar/reabrir, solicitar, aprobar, rechazar, progreso
- [X] T011 [US3] `ProjectDeliverableController`, `PhaseTransitionController`, `PhaseDecisionRequest`
- [X] T012 [US4] Componente `x-phase-stepper` y ficha `projects/show` con el punto de extensión `phases/{fase}`

## Fase 4 · Historia 5 · Plantillas (P2)
- [X] T013 [US5] Test de configuración de la plantilla
- [X] T014 [US5] `Admin\PhaseTemplateController`, `PhaseTemplateRequest`, vista

## Fase 5 · Demo y contrato
- [X] T015 `DemoSeeder` con 5 proyectos, uno en cada fase, con aprobaciones reales
- [X] T016 `contracts/phase-service.md` para Cristina y Bryan
