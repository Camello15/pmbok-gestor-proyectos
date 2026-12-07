# Tareas: CMI básico de proyecto y portafolio

**Entrada:** [spec.md](spec.md), [plan.md](plan.md), [data-model.md](data-model.md), [research.md](research.md), [quickstart.md](quickstart.md)

> Convención Spec Kit: `[P]` indica trabajo paralelizable; cada tarea incluye su criterio de término. Las pruebas preceden al código de producción (Constitución IV). Las dependencias se indican por ID o especificación.

## Fase 0: Aclaraciones e integración de dependencias

- [ ] T001 Solicitar/obtener aclaración de los puntos que la documentación deja abiertos: significado de “tras 15 días”, inclusión y zona horaria del límite de rechazo de 7 días, y estadístico/ventana para SC-002. No modificar `spec.md` ni `plan.md`; mientras no haya respuesta, bloquear únicamente las pruebas y verificaciones que dependan de esas fronteras. **Criterio:** cada punto tiene respuesta acordada o permanece señalado como pendiente; no se adoptan fronteras por inferencia. **Dependencia:** ninguna.
- [ ] T002 Verificar la dependencia declarada con la Spec 004 cuando sus artefactos estén disponibles: contrastar los datos de Inicio que 004 realmente exponga con los indicadores de 005, sin añadir KPIs que 005 no define. **Criterio:** queda comprobado si los KPIs básicos pueden calcularse únicamente con datos de 003 o si existe un dato de 004 explícitamente requerido; cualquier discrepancia se eleva para aclaración antes de ampliar el alcance. **Dependencia:** Spec 004 para la integración; no bloquea el desarrollo inicial basado en 003.

## Fase 1: Servicio de KPIs y semáforo — pruebas unitarias primero

- [ ] T003 [P] Crear pruebas unitarias de `ScorecardService::health()` para antigüedad: amarillo a 31 y no amarillo a 30 días; rojo a 61 y no rojo a 60 días. Comprobar precedencia roja sobre amarilla y motivos visibles. **Criterio:** los casos corresponden a los límites estrictos `>` de `spec.md`; las pruebas fallan antes del servicio y pasan después. **Dependencia:** ninguna; estas fronteras están definidas.
- [ ] T004 [P] Crear pruebas unitarias de reglas no dependientes de la interpretación temporal: fecha prevista vencida/no vencida/nula; proyecto suspendido; porcentaje obligatorio inferior, igual y superior a 50 % cuando hayan transcurrido claramente más de 15 días; rechazo claramente dentro/fuera de 7 días (por ejemplo, 3 y 10 días antes). **Criterio:** cada condición tiene caso que activa y caso que no activa; una fecha nula no produce alerta de vencimiento; exactamente 50 % no cumple “menos del 50 %”. **Dependencia:** ninguna.
- [ ] T005 Crear pruebas unitarias de las fronteras temporales pendientes: día 15 para la regla de entregables incompletos y límite exacto de 7 días para rechazo reciente. **Criterio:** se escriben/ejecutan tras T001 acordar sus fronteras y zona horaria; hasta entonces la tarea queda pendiente, sin codificar una interpretación. **Dependencia:** T001.
- [ ] T006 [P] Crear pruebas unitarias de KPIs de proyecto: fase, días, entregables obligatorios completos/pendientes (excluyendo opcionales), transición pendiente y avance contado como fases `completada` de 5 usando `PhaseService::progress()`. **Criterio:** fixtures conocidos producen conteos exactos; la fase actual en curso no cuenta como completada. **Dependencia:** ninguna.
- [ ] T007 Crear pruebas unitarias de agregación del portafolio: total por estado, distribución por fase, proyectos por gerente, lista de alertas rojas/amarillas y aprobaciones pendientes. Usar fixtures cuya salud dependa de condiciones ya cubiertas por T003/T004. **Criterio:** los agregados coinciden con un conjunto determinista de proyectos y responsables. **Dependencia:** T003, T004, T006.
- [ ] T008 Implementar `app/Services/ScorecardService.php` con `projectKpis(Project)`, `portfolioKpis(User)` y `health(Project)`, reutilizando `Project`, `Project::daysInCurrentPhase()`, `pendingTransition()`, `PhaseService::progress()` y datos embebidos. No persistir KPIs ni instantáneas. **Criterio:** pasan T003, T004, T006 y T007; se implementan las condiciones ya probadas sin fijar las fronteras pendientes de T005. **Dependencia:** T003, T004, T006, T007.
- [ ] T009 Completar y probar las fronteras temporales del semáforo en el servicio. **Criterio:** tras T001, T005 pasa con las fronteras acordadas y se integra la lógica correspondiente sin alterar los umbrales de `spec.md`. **Dependencia:** T001, T005, T008.

## Fase 2: Inicio por rol y resumen de portafolio

### Pruebas feature primero

- [ ] T010 Crear prueba feature del inicio Superadmin: conteos por estado, distribución por fase, proyectos por gerente, alertas y aprobaciones pendientes. **Criterio:** `/` autenticado como Superadmin muestra secciones y valores del fixture; los enlaces se prueban separadamente en T013. **Dependencia:** T009.
- [ ] T011 [P] Crear prueba feature del inicio de gerente: resumen de proyectos asignados y ausencia de proyectos ajenos. **Criterio:** `/` no contiene nombres ni enlaces de proyectos de otro gerente. **Dependencia:** T009.
- [ ] T012 [P] Crear prueba de accesibilidad de la tabla del gráfico. **Criterio:** el HTML renderizado presenta una tabla con encabezados asociados y valores de fases verificables sin depender del canvas o JavaScript. **Dependencia:** T009.
- [ ] T013 [P] Crear prueba feature de los enlaces del resumen: cada proyecto mostrado apunta al destino `/proyectos/{project}/cmi` correspondiente, sin solicitar todavía esa ruta. **Criterio:** el `href` contiene el identificador del mismo proyecto; no exige que la ruta esté implementada en esta fase. **Dependencia:** T010, T011.

### Implementación

- [ ] T014 Integrar `ScorecardService` en `DashboardController` y reemplazar el resumen en `resources/views/dashboard.blade.php` por los paneles de inicio según rol, incluyendo los destinos de enlace verificados en T013. **ARCHIVOS COMPARTIDOS CON CRISTINA:** `app/Http/Controllers/DashboardController.php` y `resources/views/dashboard.blade.php`; coordinar cambios concurrentes de 004/006/007/009 antes de integrar. **Criterio:** pasan T010–T013; gerente solo recibe y ve sus proyectos, y Superadmin ve los agregados requeridos y enlaces con destino correcto. **Dependencia:** T009–T013.
- [ ] T015 Añadir gráfico de barras con Chart.js e inicializarlo desde `resources/js/app.js`, conservando la tabla textual accesible equivalente. Usar npm para añadir Chart.js y generar/versionar `package-lock.json` junto con `package.json`, ya que el repositorio usa `npm install` y no tiene lockfile de Node. **ARCHIVOS COMPARTIDOS CON CRISTINA:** `resources/js/app.js` y `package.json`/`package-lock.json`; coordinar con 006, que puede incorporar Gantt y dependencias frontend. **Criterio:** `npm run build` compila; los valores del gráfico y tabla coinciden; la tabla sigue disponible sin JavaScript. **Dependencia:** T012, T014.

## Fase 3: CMI de proyecto y autorización

### Pruebas feature primero

- [ ] T016 Crear pruebas feature de `GET /proyectos/{project}/cmi` para Superadmin y gerente asignado: verificar fase, días, entregables, avance de cinco fases, transición pendiente y semáforo. Comparar con la ficha solo los valores que ambas vistas comparten actualmente (fase, progreso y conteos de entregables); comprobar los demás contra fixtures deterministas y los métodos existentes. **Criterio:** ambas personas autorizadas reciben los indicadores requeridos y los valores compartidos coinciden con la ficha actual. **Dependencia:** T009.
- [ ] T017 Crear prueba de autorización negativa: gerente intenta abrir el CMI de proyecto ajeno. **Criterio:** respuesta HTTP 403 y no se devuelve contenido ni KPIs del proyecto. **Dependencia:** T016.

### Implementación

- [ ] T018 Añadir ruta nombrada `projects.scorecard` para `/proyectos/{project}/cmi` y un `ScorecardController` delgado que autorice con `ProjectPolicy::view` antes de solicitar los KPIs al servicio. **ARCHIVO COMPARTIDO CON CRISTINA:** `routes/web.php`; coordinar cambios concurrentes y preservar sus rutas. **Criterio:** pasan T016 y T017; solicitudes autorizadas muestran el CMI y las ajenas reciben 403 sin contenido. **Dependencia:** T016, T017.
- [ ] T019 Crear `resources/views/scorecard/projects/show.blade.php` para mostrar todos los indicadores requeridos y motivos textuales de salud usando componentes y clases existentes. **Criterio:** T016 pasa con comparación de valores compartidos limitada a lo que presenta la ficha; los demás valores corresponden a los datos de prueba. **Dependencia:** T018.

## Fase 4: Integración 004, rendimiento y calidad

- [ ] T020 Completar el punto de integración de la Spec 004 mediante T002 una vez que sus artefactos estén disponibles; comprobar el CMI con un proyecto que tenga los datos de Inicio implementados. **Criterio:** queda verificado el uso de cualquier dato de 004 que esté explícitamente requerido por la Spec 005; si ninguno corresponde a sus KPIs, esa conclusión queda documentada para revisión, sin agregar métricas nuevas. La aceptación/integración final de 005 respeta la dependencia declarada en `spec.md`. **Dependencia:** T002, T014, T019 y disponibilidad de la Spec 004. El trabajo basado en datos de 003 puede avanzar antes.
- [ ] T021 Verificar SC-002 con cinco proyectos y la observabilidad existente: consultar `/` y revisar la duración por ruta en Grafana frente al límite `< 1 s`, usando el estadístico y ventana acordados en T001. **Criterio:** el resultado observado queda por debajo del segundo bajo la medición acordada. Registrar evidencia puede ayudar a la revisión, pero no es un entregable ni criterio de aceptación adicional de la Spec 005. **Dependencia:** T001, T014, T015, T020.
- [ ] T022 Ejecutar la suite relacionada y controles de calidad del proyecto; revisar cobertura, aislamiento 403, tabla accesible y regresiones en inicio/ficha/rutas existentes. **Criterio:** pruebas relevantes pasan, cobertura de la lógica nueva ≥ 80 % y Quality Gate del pipeline en verde. **Dependencia:** T003–T021.

## Archivos compartidos / coordinación

| Archivo | Tareas | Riesgo de integración |
|---|---|---|
| `routes/web.php` | T018 | Cristina agrega rutas de fase para 004/006/007/009. |
| `app/Http/Controllers/DashboardController.php` | T014 | Punto de integración del inicio; revisar cambios concurrentes antes de reemplazar su carga actual. |
| `resources/views/dashboard.blade.php` | T014 | La Spec 005 sustituye esta vista de inicio; coordinar cualquier enlace o cambio paralelo. |
| `resources/js/app.js` | T015 | Punto de entrada Vite; 006 puede añadir el Gantt u otro código frontend. |
| `package.json`, `package-lock.json` | T015 | Añadir Chart.js con npm; coordinar la dependencia Gantt prevista en 006. Actualmente no hay lockfile Node versionado. |

No modificar vistas de fase, `PhaseTemplateSeeder`, modelos/servicios de 003 ni artefactos funcionales de Cristina para implementar el CMI.

## Dependencias y límites de información

- La Spec 005 declara dependencia de 003 y 004. Se puede desarrollar y probar la lógica basada en `Project`, `PhaseService::progress()` y los campos actuales de 003 antes de integrar 004. La verificación con artefactos de Inicio y el cierre de la integración 005 esperan disponibilidad de 004 (T002/T020).
- T005 permanece pendiente hasta aclarar las fronteras temporales indicadas en T001; T008 permite desarrollar las reglas ya determinadas y T009 integra después las fronteras acordadas.
- SC-002 no define estadístico, ventana ni número de muestras. T021 usa la decisión acordada para no inventar el método de aceptación.
- Chart.js está seleccionado por la aclaración. No añadir otra librería de gráficos; generar `package-lock.json` porque el proyecto usa npm y carece actualmente de lockfile.
- Coordinar rutas y recursos frontend con Cristina antes de integrar; revisar el diff de archivos compartidos para evitar sobrescribir trabajo ajeno.
