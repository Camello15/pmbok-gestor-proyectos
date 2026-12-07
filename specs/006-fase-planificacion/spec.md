# Especificación: Fase de Planificación y líneas base

**Rama:** `006-fase-planificacion` · **Responsable:** Cristina Feijo · **Iteración:** 2 · **Depende de:** 004
**Estado:** ✅ Especificada y aclarada → **siguiente paso: `/speckit.plan`**
**Dominios PMBOK 7:** Planificación · Equipo · Incertidumbre
**Entrada:** "En la fase de Planificación el gerente debe elegir el enfoque de desarrollo (predictivo, ágil o híbrido)…" (plan.md §4, spec 006)

## Escenarios de usuario y pruebas

### Historia 1 · Enfoque y alcance (P1)
1. **Dado** un proyecto en Planificación, **cuando** el gerente elige el enfoque (predictivo, ágil o híbrido) con su justificación, **entonces** se completa `enfoque_desarrollo`.
2. **Dado** el enfoque predictivo o híbrido, **cuando** el gerente descompone el alcance en una EDT/WBS jerárquica (paquetes de trabajo con código 1, 1.1, 1.1.1), **entonces** se completa `edt_backlog` al tener al menos un paquete de trabajo.
3. **Dado** el enfoque ágil, **cuando** registra un backlog de historias priorizadas con estimación en puntos, **entonces** se completa `edt_backlog`.

### Historia 2 · Cronograma con Gantt (P1)
1. **Dado** paquetes de trabajo o historias, **cuando** el gerente crea actividades con inicio, fin, responsable, dependencias (fin-inicio) e hitos, **entonces** se ven en un diagrama de Gantt y se completa `cronograma`.
2. **Dado** una dependencia que crea un ciclo, **cuando** se guarda, **entonces** se rechaza con un mensaje claro.

### Historia 3 · Presupuesto por partidas (P1)
1. **Dado** el cronograma, **cuando** el gerente registra partidas (personal, software, hardware, servicios, reserva de contingencia) asociadas a actividades o paquetes y con su mes, **entonces** se calcula el total (BAC) y la curva de costo planificado por mes, y se completa `presupuesto`.

### Historia 4 · Equipo, riesgos, comunicaciones y calidad (P1)
1. **Matriz RACI:** miembros del equipo (no son usuarios del sistema) × entregables o actividades con R/A/C/I; validación de exactamente una A por fila → `matriz_raci`.
2. **Riesgos:** descripción, categoría, probabilidad (1-5), impacto (1-5), **severidad = probabilidad × impacto** calculada (baja 1-6, media 8-12, alta 15-25), respuesta (evitar, mitigar, transferir, aceptar o explotar), responsable y disparador → `registro_riesgos` con al menos 1 riesgo.
3. **Plan de comunicaciones:** interesado (de la spec 004), información, frecuencia, canal y responsable → `plan_comunicaciones`.
4. **Calidad:** criterios de calidad y de aceptación por entregable → `criterios_calidad`.

### Historia 5 · Aprobar y congelar las líneas base (P1)
1. **Dado** todo lo anterior, **cuando** el gerente aprueba la planificación, **entonces** se crea la **versión 1** de las líneas base de alcance, cronograma y costo, se completa `lineas_base` y esos datos ya no se pueden editar directamente.
2. **Dado** líneas base aprobadas, **cuando** se intenta editar una actividad o partida, **entonces** el sistema lo impide e indica que se use una solicitud de cambio (spec 008).

### Casos límite
- Riesgos, comunicaciones y RACI siguen siendo editables después de la línea base (no forman parte de ella).
- Cambiar el enfoque después de crear la EDT o el backlog pide confirmación.

## Requisitos funcionales
- **FR-001** a **FR-009**: un artefacto por historia (enfoque, EDT/backlog, cronograma con Gantt, presupuesto, RACI, riesgos, comunicaciones, calidad, líneas base), cada uno con su entregable del motor de fases.
- **FR-010:** Las líneas base son versionadas e inmutables; la versión vigente es la última aprobada.
- **FR-011:** Todo se audita.

## Datos que consumen otras specs (acordar con Bryan)
La spec 008 (EVM) lee la línea base vigente. Formato propuesto:
```json
// colección baselines
{ "project_id": "…", "version": 1, "approved_at": "…", "approved_by": "…", "reason": "Línea base inicial",
  "bac": 45000.0,
  "activities": [ { "id": "…", "name": "…", "start": "2026-09-01", "end": "2026-09-30", "planned_cost": 5000.0, "milestone": false } ],
  "planned_value_by_month": { "2026-09": 5000.0, "2026-10": 12000.0 } }
```
- **PV** a una fecha de corte = suma de `planned_value_by_month` hasta esa fecha (más el prorrateo del mes en curso).
- La spec 008 crea la versión N+1 al aprobar un cambio, con el mismo formato.

## Criterios de éxito
- **SC-001:** Test: la severidad se calcula bien en los 25 casos de probabilidad × impacto.
- **SC-002:** Test: una actividad de la línea base no se puede editar después de aprobarla.
- **SC-003:** El Gantt se ve en escritorio y en tableta.

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Los miembros del equipo son usuarios? → R: No; colección `team_members` por proyecto (nombre, rol, costo por hora). El costo por hora sirve en la spec 007.
- P: ¿Qué librería para el Gantt? → R: Decisión del plan; sugerencia: Frappe Gantt (MIT, ligera) o una tabla accesible con barras CSS como alternativa para lectores de pantalla.
- P: ¿Quién aprueba la planificación? → R: El gerente (registra la aprobación); la PMO controla con el paso de fase de la spec 003.

## Notas para `/speckit.plan`
- Es la spec más grande: divide `tasks.md` por historias y entrega por partes (PR 1: enfoque, EDT y cronograma; PR 2: presupuesto y líneas base; PR 3: RACI, riesgos, comunicaciones y calidad).
- Colecciones sugeridas: `wbs_items`, `backlog_items`, `activities`, `budget_items`, `team_members`, `raci_assignments`, `risks`, `communication_items`, `quality_criteria`, `baselines`, todas con `project_id` indexado.
- Pon `auto=true` en las claves de Planificación de `PhaseTemplateSeeder`. Vista: `resources/views/phases/planificacion.blade.php`.
