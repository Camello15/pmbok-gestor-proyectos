# Tareas de implementación: Fase de Inicio (Spec 004)

## Fase 1: Tests primero (TDD)
- [x] **T001** Crear `tests/Feature/Inicio/ProjectCharterTest.php` cubriendo: 403 de gerente ajeno y Superadmin en escritura, validación de campos obligatorios, guardado de borrador con auditoría, envío a aprobación (bloqueo de edición), aprobación del sponsor (sincronización de `project.budget` y autocompletado de `acta_constitucion` y `aprobacion_sponsor`), rechazo con motivo a borrador y bloqueo de paso a Planificación sin acta aprobada.
- [x] **T002** Crear `tests/Feature/Inicio/StakeholderTest.php` cubriendo: 403 de gerente ajeno, alta/edición/eliminación con auditoría, clasificación exacta en los 4 cuadrantes (escala 1–5, umbral `>= 3`), completado automático de `registro_interesados` al crear el primer interesado y reapertura (`reopenDeliverable`) al eliminar el último.

## Fase 2: Modelos, índices y servicio de dominio
- [x] **T003** [P] Crear `app/Models/ProjectCharter.php` con colección `project_charters`, casts e índice único en `project_id`.
- [x] **T004** [P] Crear `app/Models/Stakeholder.php` con colección `stakeholders`, casts, índice en `project_id` y helper de cuadrante.
- [x] **T005** Crear `app/Services/InicioService.php` implementando `saveCharterDraft`, `submitCharterForApproval`, `approveCharter`, `rejectCharter`, `createStakeholder`, `updateStakeholder` y `deleteStakeholder` integrados con `AuditService` y `PhaseService`.

## Fase 3: Validación, controladores y rutas
- [x] **T006** [P] Crear Form Requests en `app/Http/Requests/Inicio/` (`SaveProjectCharterRequest`, `ApproveProjectCharterRequest`, `RejectProjectCharterRequest`, `SaveStakeholderRequest`).
- [x] **T007** Crear `app/Http/Controllers/ProjectCharterController.php` y `app/Http/Controllers/StakeholderController.php` autorizando con `ProjectPolicy::manage`.
- [x] **T008** Registrar las rutas `/proyectos/{project}/acta` (borrador, enviar, aprobar, rechazar) y `/proyectos/{project}/interesados` (store, update, destroy) en `routes/web.php`.

## Fase 4: Interfaz Blade y semillas
- [x] **T009** Crear `resources/views/phases/inicio.blade.php` con formulario del acta de constitución, flujo de aprobación/rechazo del sponsor, formulario y tabla de interesados y matriz poder/interés de 4 cuadrantes accesible.
- [x] **T010** Actualizar `database/seeders/PhaseTemplateSeeder.php` poniendo `auto = true` en `acta_constitucion`, `registro_interesados` y `aprobacion_sponsor`, y enriquecer `DemoSeeder` si corresponde.

## Fase 5: Verificación de calidad y PR
- [x] **T011** Ejecutar PHPUnit con cobertura (`>= 80 %`), Pint (`--test`) y Larastan (`phpstan analyse`), marcar todas las tareas en `tasks.md` y abrir PR contra `main`.
