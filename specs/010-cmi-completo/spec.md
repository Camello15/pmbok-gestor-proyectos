# Especificación: CMI completo (Balanced Scorecard)

**Rama:** `010-cmi-completo` · **Responsable:** Bryan Villa · **Iteración:** 4 · **Depende de:** 005, 008
**Estado:** ✅ Especificada y aclarada → **siguiente paso: `/speckit.plan`** (después de 005 y 008)
**Entrada:** "Los cuadros de mando deben organizarse en las cuatro perspectivas del cuadro de mando integral…" (plan.md §4, spec 010)

## Escenarios de usuario y pruebas

### Historia 1 · Cuatro perspectivas (P1)
**Dado** un proyecto, **cuando** se abre el CMI, **entonces** los KPIs se agrupan en:
| Perspectiva | KPI | Fuente |
|---|---|---|
| Financiera | CPI · desviación del presupuesto (AC − PV)/PV · EAC frente a BAC | 008 |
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
