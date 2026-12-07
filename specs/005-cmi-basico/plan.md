# Plan de implementación: CMI básico de proyecto y portafolio

**Rama:** `medicion-005-008-010-012` · **Spec:** [spec.md](spec.md) · **Base:** Laravel 12, MongoDB y Blade

## Objetivo

Implementar los CMI de proyecto y portafolio requeridos por la Spec 005. La lógica de KPIs y salud queda en `App\Services\ScorecardService`, separada de las vistas y calculada al vuelo. Este servicio será el punto de extensión para la Spec 010. No se guardan KPIs ni instantáneas en esta spec.

## Arquitectura

```mermaid
flowchart LR
  U[Usuario autenticado] --> R[GET /]
  R --> DC[DashboardController]
  DC --> V[Project::visibleTo]
  DC --> SS[ScorecardService]
  SS --> P[Project y datos embebidos]
  DC --> DV[dashboard.blade.php]
  U --> PR[GET /proyectos/{project}/cmi]
  PR --> CC[ScorecardController]
  CC --> POL[ProjectPolicy view]
  CC --> SS
  CC --> PV[scorecard/projects/show.blade.php]
  DV --> JS[Chart.js + tabla textual]
```

Se mantiene MVC simple: controladores delgados, Policy existente para autorización y Service para cálculos. No se añaden repositorios, modelos persistentes para KPIs ni cambios al motor de fases. `DashboardController` continúa resolviendo `/` según rol; `ScorecardController` atiende el detalle de proyecto. La autorización de ese detalle usa `$this->authorize('view', $project)`; los listados parten de `Project::visibleTo($user)`.

## Decisiones técnicas

| Tema | Decisión para la Spec 005 | Base |
|---|---|---|
| Datos | KPIs calculados al vuelo, sin persistencia | Aclaración de la Spec 005 y ADR-004 |
| Salud | Evaluar primero todas las condiciones rojas; si alguna aplica, devolver rojo y sus motivos. Si no, evaluar amarillo. En otro caso, verde | La tabla define orden de rojo a verde; cada condición conserva los umbrales literales de `spec.md` |
| Días en fase | Reutilizar `$project->daysInCurrentPhase()` | Contrato de la Spec 003 |
| Rechazo reciente | Consultar `transitions` embebidas y considerar rechazos cuyo `decided_at` esté en los últimos 7 días | Campo y estado definidos por el motor de fases; límite de la Spec 005 |
| Fin previsto | Comparar `end_date` con la fecha actual usando la fecha de aplicación | `end_date` es la fecha prevista ya almacenada en Project |
| Entregables | Calcular completos/total entre los obligatorios de la fase actual | Contrato de la Spec 003; ignorar opcionales |
| Ciclo de vida | Reutilizar `PhaseService::progress()` y contar fases con estado `completada` sobre 5 | Contrato de la Spec 003 |
| Gráfico | Usar Chart.js, ya decidido en la aclaración, con tabla equivalente en HTML | La tabla satisface la alternativa textual requerida y no depende del canvas |
| Autorización | `view` para detalle; `visibleTo` al listar y resumir proyectos | `ProjectPolicy` y contrato 003 |
| Rendimiento | Evaluar la duración HTTP de `/` con Prometheus/Grafana en un conjunto de cinco proyectos y verificar < 1 s | SC-002 y métricas de ruta de Spec 011 |

### Precedencia y motivos de salud

El color es el nivel de mayor severidad que aplique. Se conservarán motivos legibles para todas las condiciones que determinen ese color; si una condición roja aplica, no se presentará el proyecto como amarillo aunque también cumpla una condición amarilla. Formato sugerido, consistente con el ejemplo de la spec: `Rojo: 75 días en Planificación`. Los textos deben nombrar la condición concreta.

Los límites son estrictos donde la spec usa `>`: 30 días no dispara por antigüedad amarilla; 31 sí. 60 no dispara rojo; 61 sí. La regla de progreso indica “menos del 50 %”; exactamente 50 % no dispara esa condición. El texto “tras 15 días” no precisa si se evalúa en el día 15 o después de él; queda como decisión abierta abajo.

### Fechas ausentes y avance

El método actual `daysInCurrentPhase()` devuelve 0 cuando falta el inicio en `phase_history`; se reutiliza sin inventar una fecha. Un `end_date` nulo no puede considerarse vencido. La presentación de una fecha ausente como texto específico no está definida por la Spec 005 y no se impone en este plan.

El avance del ciclo de vida es la cantidad de fases cuyo estado en `PhaseService::progress()` es `completada`, expresada sobre 5. La fase actual en curso no cuenta como completada. No se deriva el avance de los entregables de fases futuras.

## Datos y componentes existentes

- `Project`: `status`, `current_phase`, `end_date`, `deliverables`, `transitions` y `phase_history`.
- `Project::visibleTo()`, `daysInCurrentPhase()`, `pendingTransition()` y `pendingRequiredDeliverables()`.
- `PhaseService::progress()` y `Phase` / `ProjectStatus`.
- `DashboardController` y `dashboard.blade.php` son la página de inicio existente que FR-005 reemplaza.
- `RecordPrometheusMetrics` y `pmbok_http_request_duration_seconds` registran duración por patrón de ruta; Grafana ya está aprovisionado por la Spec 011.
- El frontend usa Vite y Tailwind; Chart.js no está actualmente declarado en `package.json`, así que su incorporación y lockfile deben limitarse a esta spec y justificarse por la decisión explícita de la aclaración.

## Archivos previstos

Crear:

- `app/Services/ScorecardService.php`
- `app/Http/Controllers/ScorecardController.php`
- `resources/views/scorecard/projects/show.blade.php`
- Pruebas unitarias de `ScorecardService` y pruebas feature del inicio y detalle.

Modificar:

- `app/Http/Controllers/DashboardController.php`
- `routes/web.php`
- `resources/views/dashboard.blade.php`
- `package.json` y el lockfile del gestor vigente para Chart.js; punto de entrada JS o módulo dedicado y vista para el gráfico.

No se prevén cambios a `Project`, `ProjectPolicy`, `PhaseService`, `PhaseTemplateSeeder`, colecciones MongoDB ni esquema: las capacidades requeridas existen y la spec solo calcula y presenta datos.

## Integración con otras specs y archivos compartidos

- **003:** consumidor de contrato; reutilizar métodos existentes sin alterar el motor ni la ficha.
- **004:** dependencia declarada en `spec.md`. Los indicadores listados no especifican lectura de acta/interesados. El CMI debe funcionar con el estado disponible de 003; cualquier KPI adicional de Inicio queda fuera de esta planificación.
- **011:** usar las métricas existentes para observar `/`; no duplicar métricas de solicitudes ni cambiar los dashboards de observabilidad dentro de esta spec.
- **010:** extenderá `ScorecardService`; conservar métodos públicos pequeños y tipados (`projectKpis`, `portfolioKpis`, `health`) y no fijar ahora umbrales configurables ni instantáneas.
- **Cristina (004/006/007/009):** `routes/web.php` y los controladores/vistas de inicio son puntos de integración compartidos. Evitar cambios fuera de esos archivos y revisar el diff antes de integrar. No modificar vistas de fase, entregables, plantillas ni datos de sus specs. La vista de ficha del proyecto no necesita cambios para añadir una ruta CMI independiente.

## Estrategia de pruebas y calidad

Aplicar test-first de la constitución. Escribir primero:

1. Tests unitarios de precedencia, motivos y límites del semáforo (incluidos 30, 31, 60 y 61 días), más rechazo reciente, fin vencido, suspensión y porcentaje de entregables.
2. Tests de agregación de KPIs del proyecto y portafolio con fixtures deterministas; verificar avance 0/5 y fases previamente completadas.
3. Tests feature del rol Superadmin, aislamiento del gerente en `/` y respuesta 403 al consultar `/proyectos/{project}/cmi` ajeno.
4. Tests feature de aprobaciones pendientes, navegación a detalle y contenidos exigidos en dashboard y CMI.
5. Verificación de que los datos de la tabla textual coinciden con las series del gráfico.
6. Medición del criterio SC-002 mediante la métrica HTTP ya existente y Grafana con cinco proyectos.

Mantener cobertura ≥ 80 % en la lógica nueva y ejecutar las verificaciones de calidad definidas por el proyecto en la etapa de implementación. Esta planificación no ejecuta pruebas.

## Decisiones pendientes de aclaración

No se resuelven por inferencia en el plan:

1. La frase “menos del 50 % ... tras 15 días”: si el umbral temporal empieza al cumplir exactamente 15 días o solo después del día 15. Hasta aclararlo, conservar literalmente el requisito en implementación y solicitar aclaración antes de fijar la frontera.
2. “Solicitud de paso rechazada en los últimos 7 días”: confirmar si el intervalo incluye el instante exacto de hace siete días y la zona horaria de referencia. Usar `decided_at` y el reloj de aplicación; no introducir zona o semántica adicional sin acordar.
3. El requisito SC-002 habla de carga “en menos de 1 s” y “se ve en Grafana”, pero no especifica estadístico, ventana ni número de muestras. Se usará la duración HTTP observada por la métrica existente; el criterio operativo exacto (una petición, promedio o p95) requiere definición para que la comprobación sea reproducible.
4. La aclaración declara Chart.js accesible junto a tabla, y FR-003 permite tabla **o** `aria-label`. Se planifica la tabla como alternativa completa; confirmar si se exige además un `aria-label` en el gráfico.
5. La dependencia con 004 está declarada, aunque la lista de KPIs no identifica un dato que necesite esa spec. No se añade indicador del acta ni de interesados sin requisito expreso.
