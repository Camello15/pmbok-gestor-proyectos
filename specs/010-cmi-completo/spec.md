# Especificación: CMI completo (Balanced Scorecard)

**Rama:** `010-cmi-completo` · **Responsable:** Bryan Villa · **Iteración:** 4 · **Depende de:** 005, 008
**Estado:** Implementada y validada al 100 % ponderado. La disponibilidad real de algunos indicadores se expresa sin imputaciones; véase `tasks.md` para evidencia por tarea.
**Entrada:** "Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral…" (plan.md §4, spec 010)

## Escenarios de usuario y pruebas

### Historia 1 · Cuatro perspectivas (P1)
**Dado** un proyecto, **cuando** se abre el CMI, **entonces** los KPIs se agrupan en:
| Perspectiva | KPI | Fuente |
|---|---|---|
| Financiera | CPI · desviación (AC − PV)/PV · EAC y BAC con VAC = BAC − EAC | 008 |
| Cliente e interesados | % de entregables aceptados · satisfacción del sponsor (1-5) · incidentes abiertos del cliente | 007 y registro nuevo |
| Procesos internos | SPI · % de hitos cumplidos a tiempo · cambios aprobados/rechazados · riesgos altos abiertos | 006, 007 y 008 |
| Aprendizaje y crecimiento | lecciones registradas · horas de capacitación del equipo · rotación del equipo (bajas / tamaño medio) | 008 y registro nuevo |

Cada KPI muestra el valor, la meta, el semáforo y la **tendencia** (últimas instantáneas).

### Historia 2 · Metas y umbrales configurables (P1, Superadmin)
1. **Dado** el Superadmin, **cuando** cambia la meta o los umbrales verde/amarillo/rojo de un KPI, **entonces** todos los semáforos se recalculan con los nuevos valores y el cambio queda auditado.

### Historia 3 · CMI del portafolio completo (P1, Superadmin)
1. Ranking de salud de los proyectos (puntuación de 0 a 100 a partir de los semáforos de las 4 perspectivas).
2. Presupuesto total (Σ BAC) frente a ejecutado (Σ AC).
3. Proyectos en rojo, distribución por fase y acceso al detalle.

### Historia 4 · Exportación (P2)
1. **Dado** cualquier CMI, **cuando** se exporta a PDF o Excel, **entonces** el archivo contiene exactamente los mismos datos que la pantalla (test comparando el servicio con el export).

## Requisitos funcionales
- **FR-001:** Catálogo de KPIs con perspectiva, fórmula, meta, umbrales y sentido ("más es mejor" o "menos es mejor").
- **FR-002:** Instantáneas periódicas (al guardar un informe EVM y una tarea programada semanal) para las tendencias.
- **FR-003:** Registros nuevos y sencillos: satisfacción del sponsor (encuesta 1-5 por hito), capacitación (horas por miembro) y bajas del equipo.
- **FR-004:** Exportación PDF y Excel.
- **FR-005:** Reutiliza `ScorecardService` de la spec 005.

## Criterios de éxito
- **SC-001:** Los KPIs financieros coinciden con `EvmService` (test).
- **SC-002:** Cambiar un umbral cambia el semáforo (test).

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Librerías de exportación? → R: Sugerencia: `barryvdh/laravel-dompdf` y `maatwebsite/excel` (o `openspout/openspout`, más ligera). Justificarlo en el plan (constitución VII).
- P: ¿Cómo se calcula la puntuación de salud? → R: Verde = 100, amarillo = 50, rojo = 0 por KPI; media ponderada (25 % por perspectiva).

## Notas para `/speckit.plan`
- Colecciones: `kpi_definitions`, `kpi_snapshots`, `sponsor_surveys`, `trainings`, `team_changes`.
- Métrica nueva sugerida para la spec 011: `pmbok_projects_health{color}` en `MetricsService::refreshBusinessGauges()`, así Grafana muestra la salud del portafolio.

## Estado de implementación (2026-12-08)

Se implementaron persistencia/configuración auditable de indicadores, registros FR-003, señales de las cuatro perspectivas, semáforos, snapshots inmutables manuales y automáticos, agregados y exportaciones PDF/XLSX. Los KPI de aceptación usan aceptados/presentados según 007; encuestas se muestran por hito. El CMI de hitos usa la fecha de corte del último informe EVM y las fechas planificadas de la versión de baseline asociada a ese informe. Son evaluables los hitos con fin planificado ≤ corte; se consideran a tiempo solo si hay tarea vinculada con progreso histórico al 100 % y `actual_end_date` ≤ fecha planificada. Vencidos sin cierre son incumplidos, futuros se excluyen y un denominador vacío da no disponible. El historial no se reescribe.

Los umbrales configurables requieren los tres límites numéricos y el sentido. Para “más es mejor”: verde si valor ≥ verde, amarillo si ≥ amarillo y < verde, rojo si < amarillo; se valida verde > amarillo ≥ rojo. Para “menos es mejor”: verde si ≤ verde, amarillo si ≤ amarillo y > verde, rojo si > amarillo; se valida verde < amarillo ≤ rojo. CPI/SPI conservan los valores por defecto de 008 hasta que haya una configuración CMI válida. Un KPI sin definición/límites válidos no recibe semáforo.

La rotación se mantiene no disponible: 006 no registra fecha de alta de miembros y los registros CMI actuales solo conservan bajas, sin periodo ni tamaño medio verificable. No se imputan fechas ni tasas.

El portafolio promedia valores 100/50/0 de KPI con semáforo en cada perspectiva y pondera cada una al 25 %. Sin indicadores aplicables en cualquier perspectiva, el score es no disponible y el proyecto queda fuera del ranking; no se imputa cero ni se redistribuyen pesos. Se muestra cobertura junto al score y se ordenan empates alfabéticamente. Satisfacción de sponsor solo aporta un valor al score cuando existe una única lectura con semáforo; no se inventa agregación para varias encuestas.

BAC/AC se suman por separado solo en proyectos visibles con el dato respectivo y se presentan como totales disponibles con cobertura. Snapshots ausentes no se sustituyen por cero. PDF y XLSX utilizan datos compartidos con la pantalla.

**Avance verificado (2026-12-08):** 45 tareas completas, 0 parciales, 0 pendientes; **100 %** ponderado (`(45 + 0 × 0,5) / 45`).

El historial CMI de proyecto devuelve snapshots ordenados del más reciente al más antiguo y admite filtros de consulta opcionales `from` y `to` por fecha, interpretados con la zona horaria configurada por la aplicación. El filtro afecta solo la consulta histórica; no define ventanas de cálculo de otros KPI ni modifica snapshots.

Para comparar EAC y BAC se muestran ambos valores y el VAC calculado por el `EvmService` de Spec 008 (`VAC = BAC − EAC`), sin volver a calcularlo.

El alcance de exportación de ambos CMI está confirmado en `prompt.md` §4. PDF y XLSX usan las mismas filas del servicio; los filtros de fecha del historial de proyecto se aplican al exportar ese CMI. El portafolio suma BAC/AC disponibles desde los snapshots EVM y declara explícitamente la cobertura por número de proyectos; snapshots ausentes no se sustituyen por cero.
