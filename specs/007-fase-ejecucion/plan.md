# Plan técnico: Fase de Ejecución (Spec 007)

## Arquitectura
- **Controlador:** `App\Http\Controllers\ExecutionController`
- **Servicios:**
  - `App\Services\ExecutionService`: gestión del tablero Kanban, registro de horas y costos directos, gestión de incidentes y flujo de entrega/aceptación del cliente.
  - `App\Services\ExecutionDataService`: contrato público consumido por Spec 008 (EVM) para calcular `actualCost(Project, CarbonInterface)` y `earnedValue(Project, CarbonInterface)` a cualquier fecha de corte.
- **Modelos MongoDB:** `Task`, `TaskProgressLog`, `TimeEntry`, `DirectCost`, `Incident`, `ClientDeliverable`.
- **Vista:** `resources/views/phases/ejecucion.blade.php` con tablero Kanban accesible por teclado (WCAG 2.1.1) y soporte opcional de arrastrar y soltar.

## Reglas de negocio
1. Una tarea al 100 % pasa automáticamente a `hecho`; una tarea en `hecho` fuerza `percent_complete = 100` y no admite valores inferiores sin cambiar de columna.
2. Cada cambio de `percent_complete` registra un punto histórico en `task_progress_log` (`task_id`, `date`, `percent_complete`).
3. No se permiten horas ni costos directos con fecha futura ni en proyectos cerrados.
4. Los entregables del cliente (`client_deliverables`) siguen el ciclo `en_trabajo` → `en_revision_cliente` → `aceptado` (o rechazo con motivo obligatorio devolviendo a `en_trabajo`).