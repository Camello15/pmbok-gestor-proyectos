# Plan de implementación: Fase de Inicio (Spec 004)

**Rama:** `004-fase-inicio` · **Responsable:** Cristina Feijo · **Spec:** `specs/004-fase-inicio/spec.md`

## 1. Resumen técnico y arquitectura
Implementar los artefactos de la fase de Inicio del marco PMBOK 7.ª edición en Laravel 12 sobre MongoDB (`mongodb/laravel-mongodb`), integrados con el portafolio y el motor de fases de la Spec 003:
- **Modelos Eloquent MongoDB:** `ProjectCharter` (`project_charters`) y `Stakeholder` (`stakeholders`), almacenados en colecciones separadas y referenciados mediante `project_id`.
- **Servicios de dominio:** `InicioService` encapsula el ciclo de vida del acta (`borrador → pendiente_aprobacion → aprobada` o rechazo a `borrador`), la sincronización de `project.budget` al aprobar el sponsor, el cálculo del cuadrante poder/interés (escala 1–5, `>= 3` alto), la auditoría mediante `AuditService` y la actualización automática de entregables vía `PhaseService::completeDeliverable()` / `reopenDeliverable()`.
- **Autorización y validación:** `ProjectPolicy::view` para lectura y `ProjectPolicy::manage` para toda operación de escritura (devuelve `403` a gerentes ajenos, Superadmin o proyectos cerrados). Form Requests dedicados (`StoreProjectCharterRequest`, `ApproveProjectCharterRequest`, `RejectProjectCharterRequest`, `StoreStakeholderRequest`, `UpdateStakeholderRequest`).
- **Interfaz Blade:** vista integrada `resources/views/phases/inicio.blade.php` con formularios accesibles (`<x-field>`), clases del sistema de diseño (`card`, `btn-primary`, `btn-secondary`, `btn-danger`, `form-input`, `table-base`, `badge`) y confirmaciones con `data-confirm`.

## 2. Verificación contra la Constitución
1. **PMBOK 7.ª edición:** cubre los dominios *Interesados* y *Enfoque de desarrollo y ciclo de vida*; completa `acta_constitucion`, `registro_interesados` y `aprobacion_sponsor` antes de habilitar el paso a Planificación.
2. **Aislamiento y mínimo privilegio:** todas las rutas autorizan contra `$project` (`view` / `manage`) y se verifican con pruebas `403` para gerentes no asignados.
3. **Trazabilidad:** `AuditService::record()` registra estado anterior y nuevo en creación, edición, envío, aprobación/rechazo del acta, actualización de `project.budget` y CRUD de interesados.
4. **Test-first:** pruebas funcionales y unitarias escritas antes de implementar (`tests/Feature/Inicio/ProjectCharterTest.php`, `tests/Feature/Inicio/StakeholderTest.php`, `tests/Unit/Services/InicioServiceTest.php`), con cobertura `>= 80 %`.
5. **MVC simple en Laravel:** Controllers delgados, Form Requests para reglas de validación, Services para lógica de negocio y vistas Blade en español (WCAG 2.2 AA).

## 3. Estructura de archivos a crear/modificar
- `app/Models/ProjectCharter.php` (nuevo)
- `app/Models/Stakeholder.php` (nuevo)
- `app/Services/InicioService.php` (nuevo)
- `app/Http/Controllers/ProjectCharterController.php` (nuevo)
- `app/Http/Controllers/StakeholderController.php` (nuevo)
- `app/Http/Requests/Inicio/*.php` (nuevos)
- `resources/views/phases/inicio.blade.php` (nueva)
- `routes/web.php` (agregar rutas `/proyectos/{project}/acta` y `/proyectos/{project}/interesados`)
- `database/seeders/PhaseTemplateSeeder.php` (cambiar `auto` a `true` en `acta_constitucion`, `registro_interesados` y `aprobacion_sponsor`)
- `database/seeders/DemoSeeder.php` (datos de demostración de Inicio si aplica)
- `tests/Feature/Inicio/ProjectCharterTest.php` y `tests/Feature/Inicio/StakeholderTest.php` (nuevos)
