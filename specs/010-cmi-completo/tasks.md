# Tareas de implementación: Spec 010 — CMI completo

**Entrada:** [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md)

> Las tareas describen el alcance de `spec.md`; las decisiones funcionales aprobadas y su trazabilidad constan en `research.md`. `[P]` identifica trabajo paralelizable después de satisfacer sus dependencias. La clasificación indica la dependencia externa principal.

> Estado: `[x]` completada con evidencia, `[~]` parcial, `[ ]` pendiente o bloqueada. Los 45 IDs están completos y la Spec queda cerrada al 100 %.

## Fase 0: contratos y decisiones necesarias

- [x] **T001** Revisión de 005–008, `prompt.md`, ADR y reglas generales completada en `research.md`. Reglas autorizadas para hitos, semáforos y score aplicadas. La rotación queda no disponible exclusivamente por falta de fechas de alta y datos históricos, sin una decisión funcional pendiente.
- [x] **T002** Contratos actuales de las fuentes revisados y mapeados; los indicadores sin fuente/definición suficiente quedan explícitamente identificados en `research.md`.
- [x] **T003** Alcance resuelto en `prompt.md` §4: exportar CMI de proyecto y portafolio con los mismos datos que la pantalla. Se eligió `barryvdh/laravel-dompdf` para PDF y `openspout/openspout` para XLSX (opción ligera sugerida por la Spec); versiones Composer `^3.1` y `^4.28`, compatibles con Laravel 12 y el PHP 8.3 mínimo del proyecto. Instalación/verificación se hizo solo en el contenedor temporal, no en el repositorio original.

## Fase 1: catálogo, configuración y registros de datos

- [x] **T004** `CmiKpiTest` verifica perspectiva, fórmula, meta, umbrales, sentido y rechazo de acceso de gerente en el catálogo.
- [x] **T005** Persistencia, alta/listado y acceso Superadmin del catálogo implementados y probados. No se inventaron metas/umbrales de arranque; el catálogo puede recibir definiciones autorizadas.
  - Corrección QA (2026-12-09): el catálogo admitía códigos inexistentes (`cpii`) o en otra perspectiva (`spi` en Aprendizaje) que el CMI ignoraba en silencio. Ahora el código se elige de `KpiDefinition::CATALOG` (16 indicadores), la perspectiva se deduce del indicador y se rechaza si no coincide; las definiciones antiguas que no aplican muestran un aviso.
- [x] **T006** Superadmin configura metas/límites; las pruebas confirman permiso, auditoría y que el semáforo se vuelve a calcular con la configuración vigente.
- [x] **T007** Ediciones de KPI auditadas. Reglas ascendente/descendente documentadas; semáforo no disponible para sentido inválido o límites incompletos/inconsistentes.
  - Corrección QA (2026-12-09): los umbrales desordenados se guardaban y el semáforo quedaba «no disponible» sin aviso. Alta y edición validan ahora el orden según el sentido (verde > amarillo ≥ rojo, o verde < amarillo ≤ rojo); meta y umbrales se guardan como número y los atributos de validación están en español.
- [x] **T008** `CmiKpiTest` valida escala 1–5, asociación a hito del proyecto y rechazo fuera de rango.
- [x] **T009** Encuestas persistidas, consultadas en las señales por proyecto y auditadas; `CmiKpiTest` pasa.
- [x] **T010** `CmiKpiTest` valida horas positivas asociadas a miembro de 006 y rechaza miembros de otro proyecto.
- [x] **T011** Registro y consulta de horas por proyecto implementados en `Training`/`KpiService`/`KpiController`.
  - Corrección QA (2026-12-09): las horas llegaban como texto y `sum('hours')` devolvía 0. `KpiService` guarda horas y calificación como número y `ScorecardService` suma en PHP, también los registros antiguos guardados como texto.
- [x] **T012** `CmiKpiTest` verifica que una baja se vincula al miembro y no se registra dos veces.
- [x] **T013** Bajas registradas en historial separado sin alterar los miembros de 006.
  - Corrección QA (2026-12-09): se rechaza una baja con fecha efectiva futura (validación `before_or_equal:today` y `max` en el formulario).
- [x] **T014** `CmiKpiTest` verifica proyecto, fecha, fuente, indicadores, historial e inmutabilidad.
- [x] **T015** Persistencia append-only e historial por proyecto implementados en `KpiSnapshot`/`KpiService`.

## Fase 2: indicadores y CMI de proyecto

- [x] **T016** `CmiKpiTest` compara CPI, SPI, EAC, BAC y VAC con `EvmService`; comprueba `(AC−PV)/PV` y PV cero sin división por cero. EAC/BAC se muestran junto con VAC según el contrato de 008.
- [x] **T017** CPI/SPI parten de los límites EVM de 008 y el CMI aplica, cuando existe configuración válida, límites por sentido sin modificar `EvmService` ni su semáforo de informes. `CmiKpiTest` prueba recalculo y límites.
- [x] **T018** `CmiKpiTest` verifica el porcentaje de aceptación con la relación de Spec 007 (aceptados/presentados), excluye productos aún no presentados y devuelve sin valor cuando el denominador es cero.
- [x] **T019** Vista muestra conteos y porcentaje aceptado/presentado, además de incidentes abiertos reportados por cliente según los estados contractuales de 007. No se aplica una ventana temporal inexistente en el requisito.
- [x] **T020** Encuestas 1–5 asociadas a hitos de 006 se presentan individualmente por hito; no se agrega promedio no solicitado. Prueba verifica asociación y visualización.
- [x] **T021** Encuestas individuales por hito muestran rating y semáforo cuando existe configuración válida; meta/tendencia usan definición e instantáneas disponibles. No se promedian encuestas entre hitos.
- [x] **T022** `CmiKpiTest` valida SPI y conteos por estados contractuales aprobada/rechazada de 008.
- [x] **T023** SPI reutiliza su semáforo EVM de 008 y cambios se cuentan por estado actual de sus registros; las Specs no fijan ventana temporal para esos conteos.
- [x] **T024** `CmiKpiTest` cubre corte, hitos futuros excluidos, no iniciados/en curso, cierres sin evidencia, tardíos, cierre en fecha límite e histórico planificado de baseline.
- [x] **T025** El KPI usa el corte del último informe EVM y fechas planificadas de la versión de baseline de ese informe. Denominador: hitos cuya fecha planificada es ≤ corte. Numerador: denominador con cierre real respaldado por progreso al 100 % hasta el corte y `actual_end_date` ≤ plan. Atrasados sin cierre son incumplidos; sin denominador válido es no disponible.
- [x] **T026** `CmiKpiTest` confirma que solo los riesgos `severity_level=alta` y `status=abierto` se cuentan; excluye riesgo cerrado.
- [x] **T027** Conteo alto-abierto implementado con campos contractuales de 008 y cubierto por `CmiKpiTest`.
- [x] **T028** `CmiKpiTest` verifica el conteo de lecciones de 008.
- [x] **T029** “Lecciones registradas” usa todos los registros del proyecto; no se requiere ventana temporal en el contrato.
- [x] **T030** `CmiKpiTest` prueba horas y bajas; el indicador de rotación se presenta explícitamente como no disponible mientras falten fechas de alta, periodo y cálculo del tamaño medio. No se inventa una tasa.
- [x] **T031** Horas, bajas y estado no disponible de rotación se exponen en el CMI con la causa concreta; prueba de vista y servicio verifica el contrato.
- [x] **T032** `ScorecardService` agrupa señales, semáforos configurables válidos, metas y valores no disponibles en las cuatro perspectivas, con historial de snapshots. No asigna valores por defecto.
- [x] **T033** Vista protegida muestra valor/meta/semáforo o indisponibilidad y tendencia desde snapshots; historial ordenado completo y filtros validados de fecha mantienen aislamiento de proyecto. Encuestas conservan lecturas por hito sin promedio inventado.
  - Corrección QA (2026-12-09): las etiquetas eran la clave con mayúsculas («Cpi», «Rotacion Porcentaje», «Clientes Interesados»). `App\Support\KpiLabel` da el nombre visible («CPI», «Rotación del equipo (%)», «Clientes e interesados») en la vista del proyecto, el inicio y las exportaciones PDF/XLSX; el catálogo muestra perspectiva, sentido y umbrales legibles en lugar de JSON.

## Fase 3: snapshots y CMI del portafolio

- [x] **T034** `EvmReportIntegrationTest` verifica captura al guardar EVM; `CmiKpiTest` verifica captura semanal, aislamiento por proyecto e idempotencia por semana. El scheduler usa la frecuencia semanal de FR-002 y `config('app.timezone')`.
- [x] **T035** Captura EVM y semanal conectadas. `source_event_id` determinista por snapshot EVM o proyecto/semana ISO con índice único; `schedule:list` confirma registro `cmi-weekly-snapshots`.
- [x] **T036** `CmiKpiTest` comprueba media por perspectiva, 25 % fijo, colores 100/50/0, score 0–100 y exclusión de proyectos sin una perspectiva aplicable.
- [x] **T037** Ranking incluye solo score disponible, muestra cobertura por perspectiva, no imputa ni redistribuye datos faltantes y ordena empates alfabéticamente. Prueba verifica exclusión y desempate.
- [x] **T038** Pruebas verifican las sumas BAC/AC disponibles y la cobertura independiente por indicador en el conjunto de proyectos visibles.
- [x] **T039** El portafolio suma únicamente snapshots con el dato correspondiente; informa cobertura por denominador visible y no imputa cero a proyectos sin información. El total se etiqueta como disponible, no como completo.
- [x] **T040** La vista y exportación de portafolio presentan señales, alertas, fases, enlaces, disponibilidad por perspectiva, ranking con cobertura y sumas BAC/AC con cobertura, aisladas por `Project::visibleTo`.

## Fase 4: exportación y aceptación

- [x] **T041** `CmiExportTest` compara las filas comunes con datos de `CmiExportService`, HTML PDF y contenido XLSX, incluyendo proyectos visibles/privados.
- [x] **T042** Exportación PDF de proyecto y portafolio implementada con autorización de lectura y datos del servicio.
- [x] **T043** `CmiExportTest` comprueba workbook XLSX generado desde las mismas filas del servicio para proyecto y portafolio.
- [x] **T044** Exportación XLSX implementada con OpenSpout y autorización por proyecto/Superadmin.
- [x] **T045** Validación final tras los cambios: suite CMI/exportaciones 15 pruebas y 185 aserciones; regresión completa (CMI, dashboard, 005–008 e integración/unidades EVM) 180 pruebas y 1.229 aserciones, 0 fallos y 0 warnings. Pint pasa en 8 archivos; PHPStan no reporta errores; `php -l` pasa en 152 archivos; `schedule:list` registra la tarea semanal y `git diff --check`/`git diff --cached --check` pasan. Detalle en `research.md`.

## Correcciones tras el recorrido QA (2026-12-09)

Recorrido con datos ficticios en el proyecto QA-002 y el catálogo, como Superadmin y gerente.

- **Validación:** suite completa `OK (224 tests, 1507 assertions)`; Pint PASS (201 archivos); PHPStan sin errores. Regresiones nuevas en `tests/Feature/QaRecorridoRegressionTest.php` (catálogo, umbrales, horas numéricas, baja futura).
- **Navegador:** cambiar el umbral de «Lecciones registradas» pasa el semáforo de verde a rojo y vuelve (SC-002); encuestas, capacitaciones y bajas rechazan hito ajeno, calificación 7, horas 0, fecha futura y baja duplicada con mensajes en español; exportaciones PDF/XLSX de proyecto y portafolio devuelven 200; el gerente recibe 403 en el catálogo.

## Resumen de clasificación

Avance final: 45 completas, 0 parciales y 0 pendientes/bloqueadas (45 IDs únicos). El avance ponderado es 100 %, con `(45 + 0 × 0.5) / 45`.

- **Independiente de otras Specs:** T001–T009, T014–T015, T020–T021, T024–T025, T030–T033, T036–T045 (algunas dependen de tareas internas de 010).
- **Dependiente de Spec 006:** T010–T013, T024–T026, T030–T031; T027 también depende de 008.
- **Dependiente de Spec 007:** T018–T019.
- **Dependiente de Spec 008:** T016–T017, T022–T023, T028–T029, T034–T035, T038–T039.
- **Regla que requiere dato de fuente:** T030/T031 muestran rotación no disponible hasta disponer de altas, periodo y tamaño medio; no es bloqueo funcional de la Spec.
- **Dependencia combinada 006/007/008:** T002, T032.

Los números de tarea reflejan un orden de entrega, no autorización para trabajar contra dependencias ausentes. Las tareas de fuentes externas se inician solo cuando su contrato e implementación estén disponibles; no se crean sustitutos locales para simularlas.

## Correcciones tras el recorrido integral (2026-12-09)

- El catálogo de indicadores tiene acceso desde la sección «CMI del portafolio» del inicio de la PMO («Configurar indicadores»); antes solo se alcanzaba escribiendo la URL.
- Si se rechaza una actualización de metas o umbrales, el formulario de ese indicador conserva lo escrito; ni los demás indicadores ni el formulario de alta reciben esos valores.
- El texto del catálogo usa ≥/≤, como los mensajes de error.
- Las encuestas al sponsor muestran la fecha como dd/mm/aaaa hh:mm y el historial de instantáneas traduce el origen («Informe EVM», «Captura semanal», «Captura manual»).
- Cubierto por `QaRecorridoRegressionTest::test_spec010_umbrales_rechazados_conservan_lo_escrito_solo_en_su_formulario`.
