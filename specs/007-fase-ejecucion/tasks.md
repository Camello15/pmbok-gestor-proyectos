# Tareas: Fase de Ejecución (Spec 007)

- [x] **T001** [TDD] Crear pruebas de tablero Kanban accesible, regla `100 % <-> hecho`, `task_progress_log` y cálculo numérico de `EV` (`ExecutionKanbanAndEvTest`).
- [x] **T002** Implementar modelos `Task` y `TaskProgressLog` y `ExecutionDataService` (`actualCost` y `earnedValue` para Spec 008).
- [x] **T003** Implementar `ExecutionService`, `ExecutionController`, rutas y vista `resources/views/phases/ejecucion.blade.php` con Kanban accesible por teclado y drag-and-drop.
- [x] **T004** [TDD] Crear pruebas de horas reales (`horas * tarifa`), costos directos, validación contra fechas futuras y `AC` acumulado (`ExecutionCostAndHoursTest`).
- [x] **T005** Implementar modelos `TimeEntry` y `DirectCost`, formularios y lógica en `ExecutionService` / `ExecutionController` completando `registro_horas_costos`.
- [x] **T006** [TDD] Crear pruebas de registro y filtrado de incidentes (incluyendo `reported_by_client`) y ciclo de aceptación/rechazo de `client_deliverables` (`ExecutionIncidentsAndDeliverablesTest`).
- [x] **T007** Implementar modelos `Incident` y `ClientDeliverable`, formularios y sección UI completando `entregables_presentados`.
- [x] **T008** Actualizar `PhaseTemplateSeeder.php` con `auto = true` en Ejecución y verificar Pint, PHPUnit y Larastan.