# Tareas: Fase de Cierre (Spec 009)

- [x] **T001** Crear `plan.md`, `data-model.md`, `tasks.md` y modelos `ProjectClosure` y `ConsolidatedLesson`.
- [x] **T002** Implementar `SimplePdfService` y `ClosureService` (verificación formal con bloqueo SC-001, informe final frente a línea base, lecciones consolidadas y flujo de aprobación PMO).
- [x] **T003** [TDD] Crear `tests/Feature/Cierre/ClosureChecklistAndReportTest.php` probando bloqueo por entregable sin aceptar o cambio pendiente, generación del informe final y descarga PDF.
- [x] **T004** [TDD] Crear `tests/Feature/Cierre/ClosureLessonsAndApprovalTest.php` probando consolidación de lecciones, repositorio del portafolio, aprobación/rechazo PMO y bloqueo 403 tras cierre (`SC-001`, `SC-002`).
- [x] **T005** Crear `FormRequest`s, `ClosureController`, `LessonRepositoryController` y registrar rutas en `routes/web.php`.
- [x] **T006** Crear vistas `resources/views/phases/cierre.blade.php`, `resources/views/lessons/index.blade.php` y adaptar `projects/show.blade.php` y `layouts/app.blade.php`.
- [x] **T007** Actualizar `PhaseTemplateSeeder.php` con `auto => true` para `aceptacion_formal`, `informe_final` y `lecciones_aprendidas`.
- [x] **T008** Ejecutar Pint, PHPUnit y Larastan sin errores y abrir Pull Request.