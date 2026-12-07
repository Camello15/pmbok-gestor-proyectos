# Contrato: motor de fases para las specs 004-009

Este documento es lo que **Cristina (004, 006, 007, 009)** y **Bryan (005, 008, 010)** necesitan para enchufar sus pantallas al portafolio sin tocar el código de la spec 003.

## 1. Autorización
```php
// Leer un proyecto (gerente asignado o Superadmin):
$this->authorize('view', $project);
// Escribir cualquier artefacto del proyecto (solo el gerente asignado y si no está cerrado):
$this->authorize('manage', $project);
// Listar solo los proyectos que el usuario puede ver:
Project::visibleTo($request->user())->get();
```
Cada spec debe tener un test que compruebe el **403 de un gerente ajeno** en sus rutas (constitución II).

## 2. Completar o reabrir un entregable
```php
use App\Services\PhaseService;

app(PhaseService::class)->completeDeliverable($project, 'acta_constitucion', $user, 'Acta v2 aprobada');
app(PhaseService::class)->reopenDeliverable($project, 'acta_constitucion', $user); // si el acta vuelve a borrador
```
- Lanza `DomainException` si la clave no existe o el proyecto está cerrado.
- Es idempotente: completar algo ya completo no hace nada.
- Audita `entregable.completado` / `entregable.reabierto` automáticamente.

## 3. Claves de entregables (catálogo en `database/seeders/PhaseTemplateSeeder.php`)
| Fase | Clave | Obligatorio | Spec |
|---|---|---|---|
| Inicio | `acta_constitucion` | sí | 004 |
| Inicio | `registro_interesados` | sí | 004 |
| Inicio | `aprobacion_sponsor` | sí | 004 |
| Planificación | `enfoque_desarrollo`, `edt_backlog`, `cronograma`, `presupuesto`, `matriz_raci`, `registro_riesgos`, `plan_comunicaciones`, `criterios_calidad`, `lineas_base` | sí | 006 |
| Ejecución | `tablero_tareas`, `registro_horas_costos`, `entregables_presentados` | sí | 007 |
| Ejecución | `registro_incidentes` | no | 007 |
| Seguimiento y control | `informe_valor_ganado`, `seguimiento_riesgos` | sí | 008 |
| Seguimiento y control | `control_cambios`, `lecciones_en_curso` | no | 008 |
| Cierre | `aceptacion_formal`, `informe_final`, `lecciones_aprendidas` | sí | 009 |

**Al implementar tu spec:** cambia el sexto valor (`auto`) de tus filas a `true` en `PhaseTemplateSeeder::CATALOG`. Desde ese momento el entregable ya no se marca a mano y solo lo completa tu pantalla. Si necesitas una clave nueva, añádela al catálogo en tu PR.

## 4. Vista de la fase
Crea `resources/views/phases/{fase}.blade.php` (`inicio`, `planificacion`, `ejecucion`, `seguimiento_control`, `cierre`). La ficha del proyecto la incluye automáticamente con la variable `$project` cuando el proyecto está en esa fase. Usa las clases del sistema de diseño (`card`, `btn-primary`, `form-input`, `table-base`…) y el componente `<x-field>`.

## 5. Auditoría
```php
app(\App\Services\AuditService::class)->record('riesgo.creado', $risk, [], $risk->only([...]), projectId: $project->id);
```

## 6. Datos útiles para el CMI (Bryan)
- `$project->current_phase` (enum `Phase`), `$project->daysInCurrentPhase()`
- `$project->deliverablesFor($phase)`, `$project->pendingRequiredDeliverables()`
- `app(PhaseService::class)->progress($project)`: estado de las 5 fases con entregables hechos y pendientes
- `$project->budget` (presupuesto preliminar; la línea base de costo llega con la spec 006)

## 7. Cierre (spec 009)
El paso desde Cierre no existe en el motor. La spec 009 debe cambiar `status` a `cerrado` (`ProjectStatus::Cerrado`) con su propia aprobación; con eso, `isReadOnly()` bloquea toda escritura en `PhaseService`, `ProjectService` y `ProjectPolicy::manage`.
