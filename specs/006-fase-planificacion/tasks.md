# Tareas de implementación: Fase de Planificación y líneas base (Spec 006)

## Entrega 1 (PR 1): Enfoque, EDT/Backlog y Cronograma con Gantt
- [x] **T001** [TDD] Crear tests/Feature/Planificacion/ScopeAndScheduleTest.php cubriendo: 403 de gerente ajeno, selección de enfoque (enfoque_desarrollo), EDT jerárquica vs Backlog ágil (edt_backlog), creación de actividades/hitos (cronograma) y rechazo de dependencias circulares (A -> B -> A).
- [x] **T002** Crear modelos ProjectPlan, WbsItem, BacklogItem y Activity.
- [x] **T003** Implementar gestión de enfoque, EDT/backlog y cronograma con detección de ciclos (DFS) en PlanningService + auditoría y PhaseService.
- [x] **T004** Crear controladores, Form Requests, rutas /proyectos/{project}/planificacion/* y sección de alcance + diagrama de Gantt accesible en resources/views/phases/planificacion.blade.php.
- [x] **T005** Actualizar PhaseTemplateSeeder.php con auto = true en los entregables de Planificación y verificar Pint + PHPUnit + Larastan.

## Entrega 2 (PR 2): Presupuesto y Líneas Base inmutables
- [x] **T006** [TDD] Crear tests/Feature/Planificacion/BudgetAndBaselineTest.php cubriendo: cálculo de BAC y planned_value_by_month (presupuesto), aprobación de línea base v1 (lineas_base), bloqueo de edición en EDT/actividades/presupuesto tras aprobar línea base (SC-002) y continuidad de edición en riesgos/RACI/comunicaciones.
- [x] **T007** Crear modelos BudgetItem y Baseline siguiendo el contrato JSON con la Spec 008.
- [x] **T008** Implementar cálculo de presupuesto mensual, generación de snapshot inmutable Baseline v1 y guardas de bloqueo en PlanningService.
- [x] **T009** Agregar UI y endpoints de presupuesto por partidas y aprobación de línea base en planificacion.blade.php.

## Entrega 3 (PR 3): Equipo/RACI, Riesgos, Comunicaciones y Calidad
- [ ] **T010** [TDD] Crear tests/Feature/Planificacion/TeamRiskQualityTest.php cubriendo: team_members con costo/hora, validación de exactamente una A por fila en RACI (matriz_raci), los 25 casos de probability * impact en riesgos (SC-001, registro_riesgos), plan de comunicaciones vinculado a interesados (plan_comunicaciones) y criterios de calidad (criterios_calidad).
- [ ] **T011** Crear modelos TeamMember, RaciAssignment, Risk, CommunicationItem y QualityCriterion.
- [ ] **T012** Implementar lógica y auditoría en PlanningService, controladores y secciones finales de resources/views/phases/planificacion.blade.php.
- [ ] **T013** Verificar cobertura >= 80 %, Pint, Larastan, marcar tasks.md y fusionar PR final.