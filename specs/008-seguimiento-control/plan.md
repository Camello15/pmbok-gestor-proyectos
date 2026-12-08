# Plan de implementación: Seguimiento, control y cambios (Spec 008)

## Alcance

Implementar la especificación `spec.md` por entregas verificables. Este plan mantiene fuera de alcance cualquier integración que dependa de funcionalidades aún no disponibles y no vuelve a implementar las Specs 005 y 006.

## Dependencias

- **Spec 006 — líneas base:** ya provee el modelo `Baseline`, BAC, snapshots de actividades con `planned_cost` y `planned_value_by_month`. 008 debe leer la línea base vigente y, al aprobar cambios, crear una nueva versión conservando las anteriores. El flujo de cambios no está implementado por la funcionalidad inicial de aprobación de 006.
- **Spec 006 — riesgos:** el esquema define la colección `risks`; 008 la reutiliza mediante el mismo nombre de colección y añade el estado de seguimiento requerido. No se crea una colección duplicada. 006 no tiene otro servicio CRUD de riesgos implementado en esta rama.
- **Spec 007 — ejecución:** implementada. `ExecutionDataService::actualCost(Project, CarbonInterface)` suma horas y costos directos con fecha hasta el corte. `earnedValue(Project, CarbonInterface)` usa la baseline de mayor versión y, por tarea vinculada a una actividad de esa baseline, toma el último progreso de `task_progress_log` con fecha hasta el corte y aplica `planned_cost`. La prueba `ExecutionKanbanAndEvTest::test_earned_value_calculates_accurately_for_cutoff_dates_sc001` valida dos cortes y excluye progreso posterior; T007 queda cubierta por esa implementación y prueba.
- **Spec 005 — CMI básico:** integrada; 008 no reimplementa sus cálculos o vistas.

## Entregas y orden

### Entrega A — motor matemático independiente (implementable ahora)

1. `EvmService` puro para BAC, PV, EV y AC.
2. Indicadores CV, SV, CPI, SPI, EAC (BAC/CPI), ETC, VAC, TCPI opcional y EAC alternativo (AC + (BAC − EV)).
3. Semáforos de CPI/SPI y resultados no aplicables sin división por cero.
4. Pruebas unitarias de fórmulas, límites, nulos y caso numérico de referencia.

T004 está completa: en Docker, PHPUnit del motor EVM y severidad terminó `OK (12 tests, 96 assertions)`, Pint pasó sobre 29 archivos PHP nuevos de 008 y Larastan/PHPStan terminó sin errores al analizar `app` y los tests de 008 seleccionados. Los diagnósticos iniciales eran PHPDoc incompleto y comparaciones redundantes en archivos 008; no se modificó código de 006/007.

### Entrega B — datos a fecha de corte (requiere contratos 006/007)

1. PV mensual se prorratea linealmente por días calendario inclusivos; las pruebas cubren fechas antes/durante/después del intervalo, fin de mes y año bisiesto.
2. `EvmReportService` consume `PlanningService::latestBaseline` y `ExecutionDataService`; el motor `EvmService` calcula indicadores sin duplicar EV/AC.
3. El desglose de partidas WBS sin actividad se conserva en el snapshot; no se asigna a actividades ni genera EV sin señal de progreso.
4. BAC se reconcilia con partidas presupuestarias y costos de cambios aprobados; si no coincide, el informe no se guarda.

### Entrega C — informes y tendencias (requiere entrega B)

1. Exponer los indicadores en la fase correspondiente.
2. Guardar instantáneas por fecha de corte y completar `informe_valor_ganado` únicamente tras generar un informe con entradas verificables. T009 está implementada y probada.
3. Probar persistencia, lectura, aislamiento y múltiples cortes.

### Entrega D — cambios, riesgos y lecciones (requiere contratos 006/007)

1. Solicitudes de cambio, aprobación/rechazo por Superadmin y auditoría.
2. Cambios de costo, cronograma y alcance aplican a un snapshot nuevo según el contrato de `spec.md` y las reglas de `research.md`; cada versión conserva N y se enlaza a la solicitud.
3. Seguimiento del registro de riesgos de 006 e incidente opcional de 007.
4. Registro de lecciones en curso y entregables de fase.

## Estado y verificación de la ejecución actual

- T001–T014 completas. T010/T011 verificadas con la suite completa de 008 y las regresiones seleccionadas de 006/007. El intento inicial falló porque el fixture de costo era cero: la aprobación no llegaba al estado aprobado, por lo que una segunda resolución por rechazo era válida. El fixture ahora usa impacto positivo y la prueba confirma éxito de la primera aprobación antes de comprobar la segunda resolución. El servicio de producción conserva sus reglas.
- Validación en Docker efímero con copia completa montada solo lectura desde el proyecto, dependencias y `composer.lock` temporales fuera del repositorio, y MongoDB aislado. PHPUnit: Spec 008 `41 tests, 319 assertions`; Planificación `7, 80`; Ejecución `6, 74`; unidades EVM/riesgo `15, 101`. Total seleccionado: `69 tests, 574 assertions`, todo PASS.
- Pint `--test`: PASS en 36 archivos. PHPStan (`phpstan.neon`): `[OK] No errors`. PHP lint: sin errores. Xdebug sobre EvmService: líneas 43/43 y métodos 6/6 (100 %), SC-001; pruebas de N+1 y preservación de N satisfacen SC-002. `git diff --check` y `git diff --cached --check` limpios. Spec 008 cerrada.

## Supuestos documentados y límites no bloqueantes

- El prorrateo lineal es una aproximación intramensual documentada; no modela perfiles diarios reales, jornadas laborales ni feriados.
- Los costos WBS no tienen señal de avance en 007 y permanecen en BAC/PV sin contribuir a EV.
- El contrato de alcance define agregar, retirar y sustituir WBS/backlog con validación del objetivo, campos, unicidad y referencias del plan; la implementación y sus pruebas pasan.
- La protección se aplica en los servicios/flujos: PlanningService bloquea cambios del plan tras aprobar la baseline; T010/T011 solo agregan una nueva versión y una clave única por solicitud impide duplicar N+1. Se conserva Baseline de 006 sin cambios. Escrituras directas que eviten esos flujos quedan fuera de la garantía.
- MongoDB standalone no soporta transacción multidocumento. La solicitud se reclama condicionalmente, el proyecto se bloquea ante aplicaciones concurrentes y la recuperación reutiliza la baseline enlazada. Índice único y estrategia de recuperación verificados por migración/pruebas.
- No se define una política de redondeo de indicadores; el motor conserva precisión de punto flotante y PV se redondea a dos decimales.
- El texto del umbral amarillo incluye 0,95, mientras que el verde dice `>= 0,95`. Se prioriza el umbral verde explícito en el límite 0,95; confirmar al definir configuración de umbrales en 010.
- El motor EVM no valida reglas de coherencia adicionales entre BAC/PV/EV/AC; las solicitudes de cambio sí validan impactos no negativos.

## Riesgos de integración

`routes/web.php`, `PhaseTemplateSeeder.php` y la vista de seguimiento son puntos compartidos. El flujo 008 crea N+1 a partir del snapshot vigente sin modificar servicios/modelos de 006. Las escrituras directas que omitan los servicios de planificación quedan fuera de la garantía de inmutabilidad.
