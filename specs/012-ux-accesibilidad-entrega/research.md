# Investigación y auditoría inicial: Spec 012

## Resultado y alcance revisado

La Spec 012 cubre auditoría Nielsen, WCAG 2.2 AA, datos de demo y documentación final. La carpeta solo contenía `spec.md`; se añadieron este plan, trazabilidad y tareas. La rama inicial fue `medicion-005-008-010-012`; el árbol ya tenía modificaciones locales/staged ajenas a 012 y se conservaron.

### Inventario de dependencias

| Spec | Evidencia encontrada | Reutilización / dependencia |
|---|---|---|
| 005 | `ScorecardService::health()` define salud verde/amarilla/roja y `DemoSeeder` crea usuarios/proyectos. | El seeder obtiene estados con el servicio existente; no se inventan semáforos. |
| 006 | `PlanningService`, modelos de planificación y baseline existen; hay vista de Planificación. | Permite completar el demo de planificación usando contratos existentes. |
| 007 | `ExecutionService`, tareas, costos, incidentes y entregables existen. | Permite completar el demo de ejecución; se requiere ampliar el seeder coordinadamente. |
| 008 | `EvmService`, cambios, riesgos y lecciones existen e integrados. | Permite demostrar Seguimiento; reutilizar modelos/servicios. |
| 009 | Spec integrada en `main`: `ClosureController`, `ClosureService`, `ProjectClosure`, `ConsolidatedLesson`, vista de Cierre, pruebas y `data-model.md` están presentes. | T007/T008 ya no dependen de una implementación pendiente. La pantalla de Cierre todavía no forma parte de las capturas ni de las vistas escaneadas con axe. |
| 010 | CMI de proyecto/portafolio, exportaciones y pruebas están implementados. | Reutilizable en guía y demostración. |
| 011 | Prometheus/Grafana, CI con k6 y captura de panel implementados; `observability` job existe. | Reutilizable en guía; axe/Lighthouse no está configurado. |

### UI existente

- `layouts/app.blade.php`: `lang="es"`, skip link, navegación etiquetada, área principal con `tabindex=-1`, mensajes `role=status/alert`.
- `components/field.blade.php`: etiqueta asociada y `aria-invalid`; se encontró `aria-describedby` vacío cuando no había ayuda ni error. Se corrigió para exponer solo IDs existentes.
- `resources/css/app.css`: foco `:focus-visible` de 3 px; `.nav-link` antes no aseguraba 24 px de alto. Se agregó `min-h-6`.
- Las pantallas principales usan encabezados de sección, etiquetas de navegación y formularios nativos. Los componentes de fase, tablas y formularios deben verificarse visualmente y con lector/teclado; la inspección de código no demuestra por sí sola WCAG.

## Matriz de reglas, criterios y pruebas

| Decisión/criterio | Estado | Regla/evidencia | Implementación/prueba | Tarea |
|---|---|---|---|---|
| Hallazgos de 10 heurísticas con severidad, pantalla, captura y corrección; corregir ≥3 | Verificado en vistas observadas | 012 Historia 1. Capturas reales de 16 vistas y evaluación a 1440×1000; no equivale a estudio con usuarios ni cubre móvil. | `docs/auditoria-ux.md` registra hallazgos/correcciones y captura por pantalla. Se corrigieron hallazgos menores; ninguno ≥3. | T002/T003 |
| Errores automáticos críticos/graves cero | Verificado en vistas observadas | Axe-core en 16 vistas: 0 violaciones, 0 críticas, 0 graves; 374 reglas aprobadas acumuladas. Una regla incompleta CMI exige juicio manual. Lighthouse login Accessibility 100/100. | Informes bajo `docs/evidencia/spec012/`. | T004 |
| Teclado, foco, contraste, etiquetas/errores, target ≥24 px, foco no oculto | Comprobaciones T005 completas en el alcance registrado | Se reutilizó la evidencia previa y se completaron las comprobaciones pendientes de Tab, activación, orden observado, regiones desplazables y Shift+Tab. Los flujos y viewports están enumerados en `tasks.md` y `docs/auditoria-ux.md`. | T005 completa; las limitaciones de cobertura se conservan y no se declara conformidad WCAG. | T003/T005 |
| Demo 1 superadmin, 3 gerentes, 5 fases, salud verde/amarilla/roja | Definida por 012; salud reutiliza 005 | 012 Historia 3; 005 `ScorecardService::health()` define vencimiento/suspensión y salud normal. | `DemoSeeder` establece proyecto vencido para rojo, suspendido para amarillo y los demás verdes; `DemoSeederTest` verifica cuentas, fases, colores y repetición idempotente. | T006 completa |
| Datos en todas las pantallas de fase | Validado | 012 Historia 3. Servicios reales de 004/006/007/008/009 están disponibles. | `DemoSeeder` genera datos de fase; la ejecución aislada y `DemoSeederTest` se completaron según la evidencia de T007/T012 en `tasks.md`. | T007 completa |
| Arquitectura y modelo MongoDB completos | Completa | `ProjectClosure` y `ConsolidatedLesson` existen y sus colecciones están descritas en `specs/009-fase-cierre/data-model.md`. | `docs/arquitectura.md` añade ambas relaciones/colecciones y enlaza los modelos de 009. | T008 completa |
| Guías por rol con capturas y usuarios de prueba | Completa para flujos implementados | 012 Historia 4; README contiene cuentas; navegador mostró cinco proyectos a Superadmin y PRY-001/PRY-004 a Ana. | La guía gerente incluye Cierre y el estado de PRY-005. No se atribuye captura visual de la pantalla de Cierre. | T009/T011 |
| Guion de demo | Definido | Aclaración 2026-12-06 de 012: lo preparan los tres integrantes. | `docs/guion-demo.md` reparte el recorrido entre Bryan, Cristina y Camilo conforme a `docs/REPARTO.md`. | T010 completa |

## Hallazgos de auditoría

La tabla visual y los límites están en [`docs/auditoria-ux.md`](../../docs/auditoria-ux.md). Los PNG son capturas del navegador temporal, no imágenes simuladas.

## Validación de implementación y navegador (2026-12-08, registro inicial)

Los resultados de esta sección son el primer registro de validación y se conservan como historial. Para el estado final prevalecen las secciones “Revisión final T005/T012” y las tareas T005/T007/T012 de `tasks.md`, que documentan las comprobaciones posteriores.

- **PASS — PHPUnit de accesibilidad:** `Spec012AccessibilityTest`, 4 tests y 27 assertions.
- **PASS — PHPUnit completa:** 185 tests, 1.272 assertions, sin fallos ni warnings (`--display-warnings`). Incluye regresiones de proyectos/fases, CMI, exportaciones, EVM y observabilidad.
- **PASS — Pint:** 2 archivos PHP verificados (`Spec012AccessibilityTest.php`, `lang/es/validation.php`).
- **PASS — PHPStan/Larastan:** `app`, prueba y traducción: `[OK] No errors`.
- **PASS — `php -l`:** 160 archivos de `app`, `tests`, `routes`, `database` y `lang` sin errores.
- **PASS — Vite:** Vite 7.3.8 generó assets en `/tmp/spec012-audit/build`, fuera del árbol del repo.
- **PASS — axe-core:** 16 vistas, 374 reglas aprobadas acumuladas, 0 violaciones/críticas/graves. Una regla `incomplete` de CMI está expuesta en el JSON y requiere juicio manual.
- **PASS — Lighthouse:** Accessibility login 100/100; el resultado solo aplica a esa URL.
- **PASS — skip y errores:** primer Tab muestra skip link 164×40; Enter enfoca `main#contenido`; mensajes españoles y relaciones de error comprobados por test.
- **Resultado inicial, supersedido:** el recorrido tabulado autenticado no produjo entonces una secuencia observable fiable. Las comprobaciones pendientes se completaron después según T005; el alcance y sus límites constan en `tasks.md` y `docs/auditoria-ux.md`.
- **Alcance inicial:** la auditoría visual inicial fue a 1440×1000 y no incluyó lector de pantalla. Después se reutilizaron resultados responsive existentes y se hicieron las comprobaciones puntuales documentadas a 375×812; no se ejecutó lector de pantalla.
- **WARN — Cierre:** Spec 009 sí está integrada. La vista no estuvo incluida en las capturas ni en las 16 vistas axe; su funcionalidad no se presenta como auditada visualmente.
- **Entorno:** contenedor `pmbok-spec008-validation-20261207`, copia `/tmp/validation`, PHP 8.4.28, PHPUnit 11.5.58 y Mongo aislado. Herramientas de browser/a11y instaladas exclusivamente bajo `/tmp`.

## Revalidación de integración (2026-12-08)

- **Integración confirmada:** `main` ya contiene Spec 009. Se corrigieron las afirmaciones obsoletas de dependencia en este archivo, el plan, la spec, las guías y `docs/arquitectura.md`.
- **Seeder:** se amplió `DemoSeeder` para que los proyectos que pasan por Seguimiento usen `EvmReportService`, `RiskService`, `ChangeRequestService` y `LessonLearnedService`; PRY-005 también mantiene el flujo de aceptación e informe final de Cierre. `DemoSeederTest` ahora comprueba los artefactos y los cuatro entregables automáticos de 008.
- **PASS anterior de integración:** Vite 7.3.8 compiló las fuentes en `/tmp/pmbok-integration-frontend`; `php -l` pasó en 147 archivos; `git diff --check` y `git diff --cached --check` pasaron.
- **No ejecutado:** PHPUnit, Pint y PHPStan. El host no tiene PHP/Composer y la imagen disponible solo contiene vendor de producción, sin PHPUnit/Pint/PHPStan. No se reinstalaron dependencias. La prueba de PHPUnit intentada quedó bloqueada por esta ausencia; el error posterior de inicialización se debió al autoload optimizado de la imagen apuntando a su propio árbol.
- En la transferencia al original, `php artisan migrate --seed --force` pasó en una base MongoDB aislada. Consultas posteriores confirmaron para PRY-004 y PRY-005 los snapshots EVM, cambios rechazados, riesgos altos abiertos y lecciones; PRY-005 además conserva aceptación formal e informe final. La prueba de regresión `DemoSeederTest` pasó en la suite completa registrada en T012.
- **PASS transferencia:** `php -l` pasó para todo PHP bajo `app`, `bootstrap`, `config`, `database`, `lang`, `routes` y `tests` dentro del contenedor de validación. Vite 7.3.8 compiló desde el original en `/tmp/pmbok-original-spec012-build`. `git diff --check` pasó sin salida.
- **Estado final:** la limitación de herramientas descrita en esta revalidación se resolvió usando el contenedor efímero con dependencias instaladas desde el lock en una copia temporal. T012 está completa: los resultados exactos constan en `tasks.md`. T005 también está completa para las comprobaciones documentadas; no se amplía la afirmación a conformidad WCAG completa ni a lector de pantalla.

## Revisión final T005/T012 (2026-12-08)

### T005 — teclado y responsive

- Se navegó en Chromium con teclado: Tab enfoca el enlace «Saltar al contenido» con foco visible; Enter mueve el foco a `main#contenido`. Se comprobó además el renderizado autenticado de administración, proyectos, scorecard y las páginas EVM, cambios, riesgos y lecciones de PRY-004.
- El inventario de controles fue amplio, pero el escaneo automatizado de la secuencia Tab no permitió certificar el recorrido completo: radios nativos comparten una parada secuencial, fechas admiten pasos internos y regiones con scroll se comportan como controles nativos. No se declara revisión manual completa ni cumplimiento WCAG 2.4.11.
- Las pruebas responsive en Chromium detectaron y corrigieron tres problemas: ancho mínimo de indicadores CMI en 375 px; cuadrícula de filtros de Auditoría insuficiente a 768 px; y propagación del ancho de tablas horizontales al viewport móvil. Después de los cambios, CMI y Auditoría mantuvieron el viewport de 375 px sin desbordamiento de documento; Auditoría se revisó también a 768, 1024, 1280 y 1440 px. Las tablas conservan su scroll horizontal interno.
- Alcance restante: comprobar manualmente, control por control, el orden lógico y que el foco no quede oculto en todos los flujos autenticados; comprobar visualmente puntos de quiebre y orientación adicionales donde haya contenido relevante. No se hizo una prueba con lector de pantalla.
- Hallazgos de integración corregidos durante la revisión: faltaban las rutas `projects.evm.*`, `projects.changes.*`, `projects.risks.*` y `projects.lessons.*` referenciadas por la vista autenticada de Seguimiento; se añadieron en `routes/web.php`. Los riesgos preexistentes de Spec 006 sin estado ahora se muestran como abiertos y cuentan con una regresión unitaria. `route:list` confirma 11 rutas y las cuatro pantallas renderizaron en el navegador.

### T012 — herramientas disponibles y ejecuciones

- `composer.json` requiere PHPUnit `^11.5`, Pint `^1.18` y Larastan `^3.0`; `composer.lock` fija PHPUnit 11.5.58, Pint 1.32.3 y Larastan 3.16.0 (PHPStan 2.4.0). `composer validate --no-check-publish composer.json` terminó correctamente.
- El contenedor de validación usa PHP 8.4, pero su `vendor` contiene dependencias de producción únicamente: no hay `vendor/bin/phpunit`, `vendor/bin/pint` ni `vendor/bin/phpstan`. No se reinstalaron dependencias ni se cambiaron versiones.
- Ejecuciones observadas: `composer test` → Artisan «Command test is not defined»; `composer lint` → `pint: not found`; `composer analyse` → `phpstan: not found`. No se pudo ejecutar PHPUnit, Pint ni PHPStan.
- Sí pasó `php -l` en `app/Models/Risk.php`, `routes/web.php` y `tests/Unit/RiskTest.php`; `php artisan route:list --path=seguimiento-control` enumeró las 11 rutas; `composer validate` pasó; Vite 7.3.8 compiló a `/tmp/pmbok-spec012-build-final`; `git diff --check` y `git diff --cached --check` terminaron sin errores.
- Las anotaciones de validación históricas anteriores registran ejecuciones previas en copias/entornos temporales. Para el estado de T012 en el proyecto original al 8 de diciembre, prevalece esta revalidación: no se encontró un entorno con los tres binarios instalados.

### Artefactos de auditoría

- `docs/evidencia/spec012/manual-a11y-results.json`: URLs, axe, pases, encabezados, landmarks, objetivos y secuencia de teclado observada.
- `docs/evidencia/spec012/lighthouse-login.json`: reporte Lighthouse.
- PNG numerados en el mismo directorio: login, error, roles, administración, cinco proyectos y CMI.

El trabajo de la ejecución previa se limitó a accesibilidad/documentación de Spec 012 (login, traducciones, prueba y evidencia); en esa ejecución no se modificaron rutas ni `PhaseTemplateSeeder.php`. La revisión final aquí documentada sí añadió las rutas de Seguimiento faltantes. La sesión de gerente mostró PRY-001/PRY-004 frente a los cinco proyectos del Superadmin.
