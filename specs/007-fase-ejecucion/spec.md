# Especificación: Fase de Ejecución

**Rama:** `007-fase-ejecucion` · **Responsable:** Cristina Feijo · **Iteración:** 2 · **Depende de:** 006
**Estado:** ✅ Especificada y aclarada → **siguiente paso: `/speckit.plan`**
**Dominios PMBOK 7:** Trabajo del proyecto · Entrega · Equipo
**Entrada:** "En la fase de Ejecución el gerente y su equipo gestionan las tareas derivadas de la planificación en un tablero Kanban…" (plan.md §4, spec 007)

## Escenarios de usuario y pruebas

### Historia 1 · Tablero Kanban (P1)
1. **Dado** un proyecto en Ejecución, **cuando** el gerente abre el tablero, **entonces** ve las tareas derivadas de las actividades (o historias) de la línea base en las columnas Por hacer, En curso, En revisión y Hecho.
2. **Dado** una tarea, **cuando** cambia su estado (arrastrando o con un selector accesible por teclado), responsable, porcentaje de avance o fechas reales, **entonces** se guarda y se audita.
3. **Dado** al menos una tarea en curso o hecha, **entonces** se completa `tablero_tareas`.

### Historia 2 · Horas y costos reales (P1)
1. **Dado** una tarea, **cuando** se registran horas (miembro del equipo, fecha, horas y descripción), **entonces** el costo real = horas × costo por hora del miembro (spec 006).
2. **Dado** una tarea, **cuando** se registra un costo directo (licencia, servicio) con su fecha e importe, **entonces** suma al costo real.
3. **Dado** registros de horas o costos, **entonces** se completa `registro_horas_costos`.

### Historia 3 · Incidentes (P2)
1. **Dado** un problema, **cuando** el gerente registra un incidente con título, descripción, prioridad (baja, media, alta o crítica), responsable, estado y resolución, **entonces** aparece en la lista filtrable.
2. Un incidente puede marcarse como "reportado por el cliente" (lo usa el CMI de la spec 010).

### Historia 4 · Entrega y aceptación del cliente (P1)
1. **Dado** un entregable terminado, **cuando** el gerente lo presenta al cliente, **entonces** queda "en revisión del cliente".
2. **Dado** la revisión, **cuando** se registra la aceptación (quién, fecha, comentario), **entonces** queda "aceptado".
3. **Dado** la revisión, **cuando** se registra el rechazo con un motivo obligatorio, **entonces** vuelve a "en trabajo" y el motivo queda visible y auditado.
4. Con al menos un entregable presentado se completa `entregables_presentados`.

### Casos límite
- No se registran horas con fecha futura ni en tareas de un proyecto cerrado.
- Una tarea al 100 % pasa a Hecho; una tarea en Hecho no puede tener menos del 100 %.

## Datos que consumen otras specs (acordar con Bryan)
La spec 008 (EVM) necesita, a una fecha de corte:
- **AC** (costo real) = suma de `time_entries.cost` + `direct_costs.amount` con `date <= corte`.
- **EV** (valor ganado) = Σ (`percent_complete` de cada tarea × `planned_cost` de su actividad en la línea base vigente).
Propuesta: un servicio `App\Services\ExecutionDataService` con `actualCost(Project, Carbon $cutoff): float` y `earnedValue(Project, Carbon $cutoff): float`, que Bryan consume sin leer las colecciones directamente.
La spec 010 usa: entregables aceptados frente a presentados e incidentes abiertos del cliente.

## Criterios de éxito
- **SC-001:** Test numérico de AC y EV con datos conocidos.
- **SC-002:** El tablero se puede usar solo con teclado (WCAG 2.1.1).

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Quién registra las horas si los miembros no son usuarios? → R: El gerente, en nombre del miembro.
- P: ¿Cómo se guarda el avance histórico para las tendencias? → R: Cada cambio de `percent_complete` se guarda en `task_progress_log` (tarea, fecha, avance), así 008 puede calcular el EV a cualquier fecha de corte.
- P: ¿Los entregables del cliente son los del motor de fases? → R: No; son los productos del proyecto (colección `client_deliverables`), definidos a partir de la EDT o el backlog.

## Notas para `/speckit.plan`
- Kanban accesible: botones "Mover a…" además del arrastre (skill `modern-web-guidance`, guías drag-and-drop).
- Colecciones: `tasks`, `task_progress_log`, `time_entries`, `direct_costs`, `incidents`, `client_deliverables`.
- `auto=true` para las claves de Ejecución; vista `resources/views/phases/ejecucion.blade.php`.
