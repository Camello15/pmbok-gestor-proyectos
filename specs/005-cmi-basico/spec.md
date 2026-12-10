# Especificación: CMI básico de proyecto y de portafolio

**Rama:** `005-cmi-basico` · **Responsable:** Bryan Villa · **Iteración:** 1 (cierre del MVP) · **Depende de:** 003 (y 004 para datos de Inicio)
**Estado:** T003–T021 implementadas y verificadas. SC-002 mantiene el umbral original `< 1 s`; su interpretación acordada y el resultado de T021 constan abajo y en `tasks.md`. T022 completa: el Quality Gate de SonarCloud aprobó el pipeline de `main` (2026-12-10).
**Entrada:** "Cada gerente necesita un cuadro de mando integral por proyecto que muestre de un vistazo la fase actual…" (plan.md §4, spec 005)

## Escenarios de usuario y pruebas

### Historia 1 · CMI del proyecto (P1, gerente y Superadmin)
1. **Dado** un proyecto visible, **cuando** se abre su CMI, **entonces** se ven: fase actual, días en la fase, entregables obligatorios completos/pendientes de la fase, avance del ciclo de vida (fases completadas de 5), solicitud de paso pendiente y un **semáforo de salud**.
2. **Dado** un proyecto con datos, **entonces** los números coinciden exactamente con la ficha del proyecto (spec 003).

### Historia 2 · CMI del portafolio (P1, Superadmin)
1. **Dado** el Superadmin, **cuando** abre el inicio, **entonces** ve: total de proyectos por estado, distribución por fase (gráfico de barras), proyectos por gerente, lista de **proyectos con alertas** (semáforo rojo o amarillo) y aprobaciones pendientes.
2. **Dado** cualquier proyecto del CMI, **cuando** hace clic, **entonces** abre el CMI de ese proyecto.

### Historia 3 · Página de inicio del gerente (P1)
1. **Dado** un gerente, **cuando** entra, **entonces** ve un resumen de sus proyectos con el semáforo de cada uno; nunca proyectos ajenos.

## Reglas del semáforo (umbrales por defecto; configurables en la spec 010)
| Color | Condición (la primera que se cumpla, de rojo a verde) |
|---|---|
| 🔴 Rojo | Días en la fase actual > 60, **o** solicitud de paso rechazada en los últimos 7 días (incluye el instante límite: `decided_at >= now()->subDays(7)`, en `America/Guayaquil`), **o** fecha de fin prevista vencida |
| 🟡 Amarillo | Días en la fase > 30, **o** menos del 50 % de los entregables obligatorios de la fase completos desde el día 15 inclusive (`>= 15` días), **o** proyecto suspendido |
| 🟢 Verde | Ninguna de las anteriores |

## Requisitos funcionales
- **FR-001:** Servicio de KPIs del proyecto y del portafolio, independiente de la vista (lo reutiliza la spec 010).
- **FR-002:** Semáforo con las reglas de arriba y el motivo visible ("Rojo: 75 días en Planificación").
- **FR-003:** Gráficos con alternativa textual accesible (tabla o `aria-label` con los valores).
- **FR-004:** Aislamiento: el gerente solo ve su CMI (test 403).
- **FR-005:** Sustituye la página `/` actual (`DashboardController`, `dashboard.blade.php`).

## Criterios de éxito
- **SC-001:** Tests unitarios del semáforo con casos frontera (30, 31, 60 y 61 días).
- **SC-002:** El CMI del portafolio con 5 proyectos carga en menos de 1 s (se ve en Grafana: ruta `/`).

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Librería de gráficos? → R: Chart.js (MIT, ligera, accesible con la tabla de datos al lado). Justificarlo en el plan.
- P: ¿Se guarda el KPI o se calcula? → R: Se calcula al vuelo en el MVP. La spec 010 añade instantáneas para tendencias.

### Sesión 2026-12-07 (Camilo)
- La alerta por menos del 50 % de entregables obligatorios completos se activa desde el día 15 inclusive (`>= 15` días).
- Un rechazo es reciente si `decided_at >= now()->subDays(7)`; el instante exacto del límite está incluido y se usa la zona horaria `America/Guayaquil`.
- **SC-002 (aprobado el 2026-12-08):** p95 del tiempo HTTP de `GET /` con ventana Prometheus de 1 minuto, 10 solicitudes de calentamiento y 100 solicitudes medidas. Se usa el dataset demo con exactamente cinco proyectos y sesión autenticada Superadmin; las 100 respuestas deben ser HTTP 200 y quedar dentro de la ventana. El p95 debe ser estrictamente inferior a 1 s. T021 verificó el criterio; evidencia en `evidence/T021-grafana-2026-12-08.json`.

## Notas para `/speckit.plan`
- Datos disponibles hoy: ver la sección 6 de `specs/003-portafolio-fases/contracts/phase-service.md` (`daysInCurrentPhase()`, `progress()`, `pendingTransition()`, `transitions`).
- Servicio sugerido: `App\Services\ScorecardService` con `projectKpis(Project)`, `portfolioKpis(User)` y `health(Project): array{color, reasons}`.
- Rutas: `/` (inicio según rol) y `/proyectos/{project}/cmi`.
