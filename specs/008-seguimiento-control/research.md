# Investigación y decisiones técnicas: Spec 008

## Decisiones funcionales para cerrar la integración (2026-12-07)

Estas decisiones convierten los contratos disponibles en reglas deterministas. No editan una baseline existente; un cambio de costo/cronograma aprobado crea una nueva versión. La aprobación de alcance se bloquea hasta definir su operación.

### PV intramensual

Para una baseline con importe `M` en `YYYY-MM`, el PV de ese mes al día `d` será `M × d / días_del_mes`, incluyendo el propio día de corte. Se suman íntegramente los meses anteriores; después del último mes planificado se conserva la suma total y antes del primer mes el PV es cero. Se redondea a dos decimales, coherente con la precisión monetaria del presupuesto 006. La regla usa calendario civil UTC/fecha (`YYYY-MM-DD`) y no altera `planned_value_by_month`. Es una interpolación lineal reproducible; no modela perfiles diarios reales, festivos ni distribuciones por actividad.

### Partidas WBS sin actividad

BAC y la curva mensual 006 incluyen todas las partidas una sola vez. El informe consulta las partidas del proyecto, separa las que tienen `activity_id` de las que solo tienen `wbs_item_id`, y guarda su desglose por id/código/nombre WBS dentro del snapshot inmutable. La suma de partidas más costos de cambios aprobados debe reconciliar con BAC; de lo contrario el informe no se guarda. No se duplican partidas que tengan ambos ids: se consideran actividad y no se vuelven a sumar al WBS. EV sigue el contrato 007 basado en actividades; los importes WBS/unallocated quedan visibles dentro de BAC/PV y no aportan EV porque no existe progreso WBS que permita reconocerlos.

### Aplicación de cambios

- Un cambio de costo agrega `impact_cost` al BAC de la baseline nueva y al mes calendario de aprobación en `planned_value_by_month`; el costo queda en el nivel agregado del proyecto porque el formulario no identifica una actividad/WBS ni un perfil temporal.
- Un impacto de días solo puede aplicarse cuando `affected_deliverables` identifica exactamente actividades del snapshot vigente; se desplaza su fecha final por `impact_days`, conservando la fecha inicial. Si un nombre no se resuelve de manera única, no se aprueba ni se crea baseline.
- La Spec 008 y el formulario actual no indican si el cambio de alcance agrega, elimina o sustituye entregables ni dan la definición nueva. Esas solicitudes quedan rechazadas para revisión antes de la aprobación; no se genera una N+1 que finja aplicar alcance.
- La solicitud aprobada se enlaza a la nueva baseline por id/versión; la N anterior se conserva. El registro y el snapshot de cambio son append-only. Una decisión rechazada no crea una baseline. La aprobación solo está disponible para cronograma/costo con impactos válidos; alcance permanece bloqueado por falta de operación semántica.
- El flujo 008 nunca actualiza/elimina una baseline existente y la prueba comprueba que N permanece igual. No se añadió un hook global al modelo `Baseline` porque pertenece a 006; una garantía frente a escrituras directas de cualquier servicio requeriría extender ese contrato compartido.

### Riesgos

006 define la colección/campos `risks`, pero no hay otro modelo o flujo CRUD de riesgo implementado en esa Spec en esta rama. El modelo 008 usa la misma colección `risks` y conserva el esquema 006, añadiendo el estado de seguimiento requerido por 008; por tanto no se crea una segunda colección ni copias de registros. La actualización de estado se audita en el mismo documento. 007 no define una referencia riesgo-incidente y el vínculo es opcional en 008, así que no se crean incidentes automáticamente ni se agrega un campo ajeno al contrato.

## Contrato del motor EVM

`EvmService::calculate(BAC, PV, EV, AC)` recibe valores numéricos o `null` y devuelve un arreglo plano de indicadores. No conoce modelos, base de datos, servicios de ejecución ni presentación. Si falta un operando requerido, el resultado de esa operación es `null`; CPI/SPI indican `no_aplica` cuando no pueden calcularse.

Se conserva la precisión de punto flotante; la especificación ofrece CPI como `0,889` en el ejemplo, pero no establece redondeo. No se redondea el valor de cálculo. El redondeo de presentación/almacenamiento queda pendiente.

## Fórmulas implementadas

- `CV = EV − AC`
- `SV = EV − PV`
- `CPI = EV / AC`
- `SPI = EV / PV`
- `EAC = BAC / CPI`
- `ETC = EAC − AC`
- `VAC = BAC − EAC`
- `TCPI = (BAC − EV) / (BAC − AC)` (opcional, incluido)
- `EAC alternativo = AC + (BAC − EV)` (aclaración de la Spec)

Toda división con denominador nulo o cero devuelve `null`, incluida CPI, SPI, EAC cuando CPI no es calculable y TCPI cuando `BAC − AC = 0`.

## Semáforo

- verde: índice `>= 0,95`;
- amarillo: índice `>= 0,85` y `< 0,95`;
- rojo: índice `< 0,85`;
- no aplicable: no se calculó el índice.

La inclusión de 0,95 en verde sigue el criterio explícito `>= 0,95`; la frase amarilla que termina en 0,95 es inclusiva de forma ambigua. Esta elección queda visible y debe cotejarse al implementar la configuración de 010.

## Contratos de datos de 006 y 007

- **Spec 006 — baseline vigente:** `Baseline` expone `version`, `bac`, `activities` (incluye `id` y `planned_cost`) y `planned_value_by_month` (mapa mensual). `PlanningService::latestBaseline()` ordena por versión descendente. El presupuesto mensual suma todas las partidas; el snapshot `planned_cost` de cada actividad suma las partidas vinculadas directamente mediante `activity_id`.
- **Spec 007 — costo real (AC):** `ExecutionDataService::actualCost(Project, CarbonInterface)` suma `time_entries.cost` y `direct_costs.amount` del proyecto cuya fecha sea menor o igual al corte, y devuelve el total a dos decimales.
- **Spec 007 — valor ganado histórico (EV):** `ExecutionDataService::earnedValue(Project, CarbonInterface)` usa la baseline de mayor versión. Para cada tarea del proyecto vinculada a una actividad de esa baseline, toma el último `TaskProgressLog` con `date <= corte` y calcula `percent_complete / 100 × planned_cost`; un progreso registrado después del corte no participa. Si hay historial pero todavía no existe log hasta el corte, el porcentaje usado es cero.
- **Evidencia para T007:** `tests/Feature/Ejecucion/ExecutionKanbanAndEvTest.php::test_earned_value_calculates_accurately_for_cutoff_dates_sc001` se ejecutó en Docker con PHP 8.4.28 y terminó `OK (1 test, 2 assertions)`. El corte 2026-09-10 produce EV 2 000 aunque hay logs posteriores; el corte 2026-09-25 produce EV 5 500. El fixture usa una sola baseline (v1), por lo que el test no compara versiones; la selección de la baseline vigente se confirma en el servicio mediante `orderByDesc('version')->first()`.

## Contrato adoptado para cambios de alcance (T010/T011)

- Una solicitud `alcance` declara operación `add`, `remove` o `replace`, tipo `wbs` o `backlog`, descripción, justificación, entregables afectados y referencia de auditoría. Agregar requiere los datos del nuevo elemento; retirar requiere un `target_ref` de la baseline vigente; sustituir requiere ambos. WBS exige código jerárquico, nombre y descripción del entregable. Backlog exige código, título, prioridad y story points.
- El objetivo se resuelve únicamente dentro del snapshot de la baseline vigente del mismo proyecto y debe coincidir exactamente una vez. El código nuevo debe ser único. Retirar/sustituir WBS con subelementos, actividades o partidas presupuestarias asociadas se rechaza para no dejar referencias huérfanas. Si ProjectPlan existe, debe admitir el tipo elegido.
- La operación cambia una copia del snapshot que se guarda en N+1. El elemento nuevo recibe ID determinista `scope-{change_request_id}` y metadato de origen. Se conservan las reglas previas de costo y cronograma: los días se suman al final de cada actividad identificada de forma única y el costo se agrega al BAC y al mes de aprobación. No se modifica N ni se actualizan documentos WBS/backlog ya aprobados.
- MongoDB de desarrollo es standalone y no soporta transacciones multidocumento. Se usa transición condicional `pendiente → aplicando`, lock por proyecto e índice unique sparse sobre `baselines.change_request_id`. La expiración de cinco minutos permite recuperar una operación; el reintento reutiliza N+1 ya insertada y termina auditoría/estado/entregable. El rechazo usa transición condicional y permite terminar efectos idempotentes al reintentarse con el mismo motivo.
- La inmutabilidad protegida es la de los flujos de aplicación: PlanningService bloquea ediciones del plan tras aprobar baseline y ChangeRequestService solo inserta N+1. No se añadió un hook al modelo compartido `Baseline` de 006; escrituras directas que eviten estos servicios quedan fuera de la garantía.

## Dependencias no bloqueantes

- No queda una decisión funcional pendiente para aplicar cambios de alcance. T010/T011 y sus validaciones están completas.
- Las partidas WBS quedan trazadas en el snapshot del informe, pero no reciben EV mientras 007 no ofrezca progreso WBS enlazable. Esto no afecta el EV de actividad que calcula el servicio 007.
- Las tareas T010–T013 de 006 para equipo/RACI/riesgos/comunicaciones/calidad continúan pendientes. El esquema de riesgo es compartido; cuando 006 incorpore su flujo CRUD debe reutilizar `risks` para mantener un solo estado de riesgo.
- El vínculo opcional entre un riesgo materializado y un incidente de 007 no tiene un mapeo definido por las specs; los incidentes ya están implementados en 007.

## Reglas de integridad añadidas a snapshots EVM

- `EvmSnapshotService::record` rechaza una baseline que pertenezca a otro proyecto, una baseline que ya no sea la de mayor versión y cualquier PV, EV o AC nulo. El cero numérico se admite: la regla de motor ya define cómo tratar denominadores cero. Estas comprobaciones evitan asociar informes incompletos o históricos con una baseline incorrecta, pero no sustituyen la generación del informe desde los servicios de 006/007.
- `EvmReportService` obtiene baseline por `PlanningService`, EV/AC por `ExecutionDataService`, PV por regla T005 y calcula indicadores por `EvmService` a través de `EvmSnapshotService`. Reconcilia partidas/cambios con BAC; el snapshot conserva operandos, desglose WBS, regla PV, baseline, proyecto y corte, además de auditoría.
- Pruebas: `EvmSnapshotTest` cubre entradas ausentes, baseline obsoleta y pertenencia de proyecto; `EvmReportIntegrationTest` cubre PV/EV/AC reales, costo posterior excluido, WBS y permisos.
- Una solicitud soportada aprobada crea baseline N+1 y completa `control_cambios`; rechazo resuelve sin nueva versión. El evento queda auditado y la línea N se conserva.

## Entregables y validación histórica

- Los eventos válidos de entregable son: guardar informe EVM verificado; aprobar cambio soportado con N+1 o rechazar solicitud; registrar cambio de estado de riesgo auditado; guardar lección auditada. El catálogo marca automáticos los cuatro para impedir marcado manual.
- Una ejecución anterior, antes de T010/T011, registró `156 tests, 961 assertions`; no se usa como evidencia para esas tareas.
- Se añadieron rutas POST EVM y flags automáticos en `routes/web.php` y `PhaseTemplateSeeder.php` en el árbol de trabajo, conservando las versiones staged previas. No se modificaron servicios/modelos de 006/007; stash intacto.

## Verificación estática y calidad de T004

- `composer.json` declara `larastan/larastan: ^3.0` en `require-dev` y el script `analyse` ejecuta `phpstan analyse --memory-limit=1G`. No hay `composer.lock` en el repositorio.
- El contenedor Docker usado para las verificaciones tiene PHP 8.4.28 y las dependencias de análisis instaladas. `phpstan.neon` carga la extensión de Larastan, analiza `app` en nivel 4 y conserva la exclusión de propiedades dinámicas únicamente dentro de `app/Models/*`.
- Ejecución final: `vendor/bin/phpstan analyse app tests/Feature/SeguimientoControl tests/Unit/EvmServiceTest.php tests/Unit/RiskTest.php --memory-limit=1G --no-progress` → `[OK] No errors`. Se analizó toda la aplicación (incluidas las dependencias de 006/007 y el código 008) y los seis tests seleccionados de 008.
- El primer análisis de `app` mostró 13 errores `property.notFound` en `ChangeRequestController`, `ChangeRequestService`, `RiskController` y `RiskService`: faltaban tipos PHPDoc de `project_id` y `status` en los modelos 008. Al incluir los tests de 008 aparecieron además propiedades sin declarar en `ChangeRequest`, `LessonLearned` y `Risk`, y dos comparaciones redundantes en `RiskTest`. Se añadieron los tipos de modelo y se cambió el cálculo esperado del test por una tabla explícita de severidades posibles. Los diagnósticos estaban en archivos locales 008; no se reportaron errores en código de 006/007.
- PHPUnit: `vendor/bin/phpunit tests/Unit/EvmServiceTest.php tests/Unit/RiskTest.php` → `OK (12 tests, 96 assertions)`. Pint: `vendor/bin/pint --test` con los controladores, Form Requests, modelos, servicios, migraciones y tests nuevos de 008 → `PASS` en 29 archivos.
- En la validación final, las dependencias de desarrollo y el lockfile temporal se generaron dentro de un contenedor efímero y copia completa de trabajo; el repositorio original se montó solo para lectura. PHPUnit, Pint, PHPStan y Xdebug se ejecutaron allí. No se modificaron dependencias del proyecto original.

## Validación final de T010/T011

- Se añadieron casos para agregar WBS, retirar WBS, sustituir backlog, objetivo ausente, código duplicado, elemento referenciado, doble resolución, permisos, auditoría, baseline anterior intacta y recuperación después de insertar N+1.
- Causa del fallo inicial: el helper de prueba creaba una solicitud `costo` con impacto 0. La regla correcta de servicio rechazaba la primera aprobación, por lo que la solicitud permanecía pendiente y el intento posterior de rechazo no generaba error. Se corrigió solo el fixture a costo positivo y la prueba ahora exige el redirect de éxito de la aprobación inicial; no se cambió la lógica ni se debilitó la validación.
- Prueba enfocada `ChangeRequestTest.php`: `OK (18 tests, 155 assertions)`. Incluye agregar/retirar/sustituir, campos obligatorios, objetivo ausente/ambiguo, duplicados, actividad/presupuesto/subelementos, permisos/aislamiento, rechazo, N+1 y N intacta, auditoría, doble decisión con mensajes exactos, lock concurrente por proyecto y recuperación tras interrupción.
- Suites finales: `tests/Feature/SeguimientoControl` → `OK (41 tests, 319 assertions)`; `tests/Feature/Planificacion` → `OK (7 tests, 80 assertions)`; `tests/Feature/Ejecucion` → `OK (6 tests, 74 assertions)`; unidades EVM/riesgos → `OK (15 tests, 101 assertions)`. Total: `69 tests, 574 assertions`.
- Xdebug 3.5.3 temporal: `EvmServiceTest` → líneas 43/43 y métodos 6/6 cubiertos (100 %), cumpliendo SC-001. SC-002 se verifica con pruebas de aprobación N+1 que confirman que N se conserva.
- Pint `--test` → PASS, 36 archivos PHP. PHPStan con `phpstan.neon` sobre `app` y pruebas pertinentes → `[OK] No errors`. `php -l` → sin errores. `git diff --check` y `git diff --cached --check` → sin errores.
- El índice unique sparse `change_request_id_unique_sparse` se aplicó y verificó en la base MongoDB aislada. Spec 008 se cierra con T001–T014 completas.
