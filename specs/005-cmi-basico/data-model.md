# Modelo de datos: Spec 005

## Decisión

La Spec 005 no crea colecciones ni campos persistentes. Los indicadores se calculan al vuelo sobre documentos operativos ya existentes, de acuerdo con su aclaración y con ADR-004. La Spec 010 podrá añadir instantáneas históricas en su propio alcance.

## Fuentes

| Fuente | Uso en el CMI | Persistencia actual |
|---|---|---|
| `projects.status` | Conteos por estado y regla de suspensión | Campo del documento `projects` |
| `projects.current_phase` | Distribución por fase y fase actual | Campo del documento `projects` |
| `projects.end_date` | Regla de fin previsto vencido | Campo opcional del documento `projects` |
| `projects.phase_history` | Inicio de fase, mediante `Project::daysInCurrentPhase()` | Subdocumento embebido |
| `projects.deliverables` | Entregables obligatorios completos/pendientes y porcentaje actual | Arreglo embebido, por fase |
| `projects.transitions` | Paso pendiente y rechazo reciente (`status`, `decided_at`) | Arreglo embebido |
| `users` | Nombre del gerente para agrupación/etiqueta | Colección existente, relación `Project::manager()` |
| `PhaseService::progress()` | Estado de las cinco fases y conteos por fase | Cálculo, no colección |

## Forma de salida del servicio (no persistida)

Los nombres exactos pueden ajustarse en la implementación conservando el contrato funcional. Datos mínimos esperados:

```php
// projectKpis(Project $project)
[
    'phase' => Phase,
    'days_in_phase' => int,
    'required_deliverables' => ['total' => int, 'completed' => int, 'pending' => int],
    'lifecycle' => ['completed_phases' => int, 'total_phases' => 5],
    'pending_transition' => ?array,
    'health' => ['color' => 'rojo|amarillo|verde', 'reasons' => list<string>],
]
```

`portfolioKpis(User $user)` agregará conteos por estado, fase y gerente; lista de proyectos con salud roja/amarilla; y aprobaciones pendientes. Para un gerente, todas las consultas y proyectos entregados deben derivarse de `Project::visibleTo($user)`. No se almacenará este arreglo.

## Índices

No se añaden índices: los datos nuevos no existen y los índices de proyectos deben mantenerse según el modelo de 003. La relación con gerente usa `manager_id`; cualquier cambio de índice requeriría evidencia de rendimiento durante implementación y coordinación con la spec responsable del modelo.
