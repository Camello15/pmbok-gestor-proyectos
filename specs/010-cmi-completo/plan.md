# Plan de implementación: CMI completo (Spec 010)

## Objetivo y alcance

Extender el CMI de proyecto y portafolio existente para cubrir las cuatro perspectivas, configurar metas y umbrales, conservar instantáneas para tendencias, capturar los registros nuevos definidos en FR-003 y exportar el CMI a PDF y Excel. El punto de extensión funcional es `App\Services\ScorecardService` de Spec 005, conforme a FR-005.

Este plan se limita a los requisitos, historias, criterios de éxito y aclaraciones de [spec.md](spec.md). No incorpora la métrica sugerida para Spec 011. Las reglas de hitos, rotación, ranking y semáforos aprobadas por el usuario el 2026-12-08 se reflejan en la implementación y trazabilidad; la única indisponibilidad funcional de datos es rotación sin historial suficiente.

## Dependencias

- **Spec 005 — CMI básico:** provee `ScorecardService`, controladores, vistas y autorización existentes. 010 amplía su contrato; no reemplaza ni duplica el CMI básico.
- **Spec 006 — planificación y riesgos:** fuente de BAC/PV y actividades/hitos planificados con fecha fin; `Baseline.activities` conserva si la actividad es hito y su fecha final planificada.
- **Spec 007 — ejecución:** `client_deliverables` expone `presented_at` y estado; tareas exponen `actual_end_date`; incidentes exponen `reported_by_client` y estado. La asociación tarea/actividad queda en el `activity_id` de ejecución.
- **Spec 008 — seguimiento y control:** provee `EvmService`, cambios, riesgos/lecciones y snapshots EVM. El informe EVM se guarda mediante `EvmReportService`; 010 captura su propio snapshot al finalizar ese flujo y lo vincula al ID del snapshot EVM.
- **Constitución VII / dependencias de exportación:** `prompt.md` §4 confirma proyecto y portafolio. Se eligieron `barryvdh/laravel-dompdf:^3.1` y `openspout/openspout:^4.28`, opción ligera sugerida por la Spec; el lock resolvió v3.1.2 y v4.33.0. Se instalaron solo en la copia temporal de validación, no en el repositorio original.

La revisión de 005–008 y documentos generales confirmó los contratos citados. Se implementaron integraciones CMI acotadas y se conservaron intactos `routes/web.php` y `PhaseTemplateSeeder.php`. La falta de datos históricos para rotación y la política de reintento de snapshots se delimitan abajo; esta última no es un criterio FR-002.

## Orden de entrega

### Entrega A — verificar decisiones y contratos

1. Reutilizar los contratos existentes de 005–008 y `prompt.md`; registrar solo las brechas reales (T001).
2. Mantener el mapa de interfaces de datos (T002).
3. Justificar dependencias y alcance de ambos CMI desde `prompt.md` §4 (T003).

Aplicar las fórmulas y reglas autorizadas para hitos, ranking y sentido de semáforos. Cuando falte una fuente verificable (rotación), presentar disponibilidad y motivo sin imputar valores.

### Entrega B — catálogo, umbrales y registros

1. Probar y crear el catálogo de KPI (T004–T005).
2. Probar e implementar configuración Superadmin y auditoría (T006–T007).
3. Probar e implementar encuestas de sponsor, capacitación y bajas del equipo (T008–T013), utilizando el contrato de miembros disponible en 006 cuando aplique.
4. Probar e implementar persistencia de snapshots KPI (T014–T015).

### Entrega C — KPIs del CMI de proyecto

Implementar cada familia con pruebas sobre su fuente, sin leer datos externos fuera del contrato confirmado:

1. Finanzas con `EvmService` (T016–T017).
2. Cliente e interesados: aceptación, incidentes y encuestas (T018–T021).
3. Procesos internos: SPI, cambios, hitos y riesgos (T022–T027).
4. Aprendizaje y crecimiento: lecciones, capacitación y rotación (T028–T031).
5. Agrupar, presentar y autorizar el CMI extendido en el proyecto (T032–T033).

Las tareas de cada fuente pueden paralelizarse una vez que T001/T002 y los contratos particulares estén cerrados.

### Entrega D — instantáneas y portafolio

1. Integrar captura al guardar un informe EVM y ejecución semanal (T034–T035).
2. Probar e implementar puntuación y ranking (T036–T037).
3. Probar e implementar BAC frente a AC del portafolio (T038–T039).
4. Presentar el portafolio completo y sus enlaces (T040).

### Entrega E — exportaciones y aceptación

1. Probar e implementar PDF y Excel desde los mismos datos de servicio que alimentan la pantalla (T041–T044).
2. Ejecutar aceptación de historias, requisitos y criterios de éxito; registrar resultados (T045).

## Arquitectura y límites de integración

- Ampliar `ScorecardService`; conservar la separación entre cálculo, controlador y Blade existente en 005.
- Mantener los permisos de proyecto y de portafolio existentes; la configuración de metas/umbrales es exclusiva de Superadmin según Historia 2.
- Persistir las definiciones y snapshots en las colecciones sugeridas por la Spec: `kpi_definitions` y `kpi_snapshots`. Los registros nuevos sugeridos son `sponsor_surveys`, `trainings` y `team_changes`.
- Reutilizar las fuentes de 006/007/008 a través de sus modelos/servicios contractuales, especialmente `EvmService`; no duplicar sus cálculos ni leer directamente colecciones ajenas si hay un servicio previsto.
- Producir pantalla y exportaciones desde `ScorecardService`/`CmiExportService`; PDF y XLSX usan las mismas filas. El export del proyecto admite los filtros de fecha del historial de pantalla.
- `routes/console.php` registra captura `weekly()` en `config('app.timezone')`; la clave ISO proyecto/semana y el índice único permiten reejecución idempotente. La política de reintento tras un fallo sigue sin contrato.

## Archivos compartidos potencialmente afectados

Los nombres concretos dependen del diseño detallado, pero la implementación probablemente tocará:

- `app/Services/ScorecardService.php` — contrato y agregación de indicadores de proyecto/portafolio.
- `app/Http/Controllers/KpiController.php` y `routes/cmi.php` — presentación, autorización y exportación, manteniendo intactas las rutas compartidas de `routes/web.php`.
- `resources/views/scorecard/projects/show.blade.php` y `resources/views/dashboard.blade.php` — CMI de proyecto y portafolio.
- `app/Services/EvmService.php`/integración EVM, además de `app/Services/EvmSnapshotService.php` si el flujo de informes de 008 permite añadir el disparador de KPI.
- `app/Services/MetricsService.php` solo si se decide en otro alcance implementar la sugerencia para Spec 011; no es requisito de 010.
- `composer.json` y `composer.lock` para DomPDF/OpenSpout; `routes/console.php` para scheduler.
- Nuevos modelos, Form Requests, servicios, migraciones de índices/colecciones y pruebas para catálogo, snapshots y registros.

`routes/web.php`, `ScorecardService`, las vistas del CMI/dashboard y el flujo EVM son archivos compartidos con trabajo de otras Specs. Antes de integrar, revisar el diff y conservar los cambios existentes de la rama; no sobrescribir archivos de 006/007/008.

## Estrategia de pruebas y criterios verificables

Aplicar pruebas antes del código en las tareas T004–T045. La cobertura debe demostrar:

- Catálogo íntegro y edición de umbrales con semáforos recalculados y auditoría (FR-001, Historia 2, SC-002).
- Igualdad de KPIs financieros con `EvmService` (SC-001).
- Los tres registros nuevos y validaciones acordadas (FR-003).
- Los KPIs por perspectiva y los cuatro campos en pantalla: valor, meta, semáforo y tendencia (Historia 1).
- Los dos disparadores de snapshots: informe EVM y tarea semanal (FR-002).
- Puntuación/ranking, sumas BAC/AC, proyectos rojos, distribución por fase y detalle del portafolio (Historia 3).
- Exportación PDF y Excel comparada contra los datos del servicio/pantalla (Historia 4, FR-004).
- Autorización de Superadmin para configuración y aislamiento de proyectos/portafolio.

Validación final posterior a las reglas aprobadas consta en `research.md`. El entorno temporal `/tmp/validation` usa Mongo aislado por el alias Docker `mongo`, sin cambiar configuración del repositorio.

## Implementación realizada y estado

- Se añadieron `KpiDefinition`, `KpiSnapshot`, `SponsorSurvey`, `Training`, `TeamChange`, `KpiService`, `KpiController`, la vista de configuración, formularios de captura en el CMI de proyecto, rutas CMI aisladas en `routes/cmi.php` y sus índices MongoDB.
- Se extendió `ScorecardService` para señales, meta y semáforo de las cuatro perspectivas. Aceptación usa aceptados/presentados según 007; encuestas 1–5 se muestran por hito y reciben semáforo individual con definición válida, sin promediar; CPI/SPI mantienen las reglas de 008 si no hay override CMI válido. Los snapshots históricos quedan inmutables.
- La configuración de indicador es exclusiva de Superadmin y audita altas/ediciones. Los registros de proyecto usan `manage` y verifican pertenencia de actividad/miembro al mismo proyecto.
- Los snapshots CMI son inmutables y filtrados por proyecto. `EvmReportService` captura por evento EVM; el scheduler captura semanalmente en zona horaria de aplicación con clave ISO proyecto/semana e índice único.
- El historial devuelve todos los snapshots del proyecto, ordenados del más reciente al más antiguo, sin truncar la consulta a una cantidad fija. Se agregaron filtros opcionales de fecha inicial/final, interpretados en zona horaria de aplicación, validados en el controlador y acotados al proyecto; esta consulta no es una ventana de cálculo de KPI.
- `portfolioKpis()` comparte señales de proyectos visibles y agrega BAC/AC disponibles desde snapshots EVM, declarando cuántos proyectos aportan fuente; los ausentes no se imputan a cero.
- Los hitos se relacionan con tareas de 007 y usan la baseline enlazada al último informe EVM. Denominador: hitos con fin planificado ≤ corte; numerador: progreso histórico al 100 % y fecha real ≤ plan. Vencidos no cerrados incumplen, futuros se excluyen y denominador vacío da no disponible.
- Rotación se presenta como no disponible con el motivo: faltan fechas de alta, periodo y cálculo del tamaño medio verificable. No se genera una tasa artificial.
- El portafolio promedia colores aplicables por perspectiva y pondera cada una 25 %. Una perspectiva sin datos vuelve el score no disponible; no imputa ni redistribuye. Ranking desempata por nombre y muestra cobertura; exportación incluye score/cobertura.
- PDF y XLSX para proyecto y portafolio usan filas comunes de `CmiExportService` y autorización por alcance.
- La única indisponibilidad de datos real esperada es la tasa de rotación: `TeamMember` carece de fecha de alta y no existe tamaño medio/periodo verificable. La vista muestra su causa y conserva el resto del indicador. Las reglas autorizadas para hitos, score/ranking y semáforos están implementadas.

## Reglas aplicadas y limitación de datos

- **Semáforos configurables:** cada señal genérica se evalúa según sentido. Ascendente: verde `v ≥ green`, amarillo `v ≥ yellow`, rojo en el resto; se exige `green > yellow ≥ red`. Descendente invierte las comparaciones y exige `green < yellow ≤ red`. Límites inválidos o incompletos dejan el semáforo sin valor. CPI/SPI usan defaults de 008 cuando no hay configuración CMI válida; `EvmService` y archivos 005–008 no se modifican.
- **Hitos:** evaluación al corte del último EVM y fechas de la baseline asociada e inmutable. Se requiere progreso log 100 % y fecha real al corte. Futuros excluidos, vencidos abiertos incumplidos, ningún denominador implica no disponible.
- **Rotación:** no disponible si faltan fecha de alta, periodo o tamaño medio. No se registran datos artificiales; la fórmula solo se calculará cuando esos datos existan.
- **Score:** promedio de estados aplicables (100/50/0) dentro de cada perspectiva y 25 % fijo. Si alguna perspectiva está vacía, no hay score/rank. No se imputan faltantes ni se redistribuye el peso; empates se ordenan por nombre. Múltiples encuestas de sponsor no se promedian.
- **Portafolio:** BAC/AC tienen sumas y coberturas separadas; solo se suman valores disponibles de proyectos visibles.
- **Snapshots:** FR-002 exige evento EVM y semanal; `America/Guayaquil` está configurada. Reintentos automáticos ante fallo no forman parte del criterio funcional de 010.

La exportación cubre ambos CMI como fija `prompt.md` §4 y los datos que requiere 010 H4/FR-004. PDF y XLSX comparten las filas de servicio; las pruebas comprueban contenido y autorización. Las fórmulas aprobadas de hitos y ranking se implementan; rotación permanece no disponible únicamente hasta contar con datos históricos reales.
