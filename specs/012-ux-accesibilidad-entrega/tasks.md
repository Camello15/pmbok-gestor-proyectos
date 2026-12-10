# Tareas de implementación: Spec 012 — UX, accesibilidad y entrega

**Entrada:** [spec.md](spec.md), [plan.md](plan.md), [research.md](research.md)

> `[x]` completa con evidencia, `[~]` parcial, `[ ]` pendiente/bloqueada. El estado de cada tarea se basa en las comprobaciones registradas; completar las tareas no implica declarar conformidad WCAG fuera del alcance evidenciado.

## Tareas

- [x] **T001** Revisar prompt, criterios de §8/§9, especificaciones dependientes, componentes, vistas, seeders, CI y documentación. Hallazgos en `research.md`.
- [x] **T002** Evaluar visualmente pantallas principales del login, recuperación, administración, dashboard y proyectos (cinco fichas/fases), CMI y ambos roles; registrar hallazgos Nielsen y capturas reproducibles en `docs/auditoria-ux.md` y `docs/evidencia/spec012/`. Hallazgo de alto impacto: ninguno. Alcance de evidencia: escritorio 1440×1000; no equivale a estudio con usuarios ni revisión móvil.
- [x] **T003** Corregir vínculos ARIA vacíos en `x-field` y elevar objetivos de navegación a 24 px; añadir pruebas de accesibilidad de renderizado y errores anunciados.
- [x] **T004** Ejecutar axe-core con reglas WCAG 2.0/2.1 A/AA y WCAG 2.2 AA en 16 vistas válidas; 0 violaciones (incluidos 0 critical/serious). Lighthouse Accessibility en login: 100/100. Informes: `docs/evidencia/spec012/manual-a11y-results.json`, `lighthouse-login.json`; las herramientas solo se instalaron en `/tmp`.
- [x] **T005** Evidencia reutilizada y comprobaciones pendientes completadas sin repetir ciclos ya demostrados: en Chromium a 1440×1000, Tab recorrió y cerró el ciclo en 8 flujos autenticados (Superadmin: inicio, proyectos, usuarios, plantillas y auditoría; gerente: inicio, proyectos y ficha). Los objetivos registrados tuvieron foco visible y permanecieron en el viewport. En CMI del Superadmin, a 375×812, el ciclo también cerró con foco visible. En una comprobación puntual a 1440×1000, el primer Tab autenticado mostró el skip link y Enter enfocó `main#contenido`; Enter activó el enlace Proyectos y envió el filtro GET de forma correcta. Se reutilizó el responsive previo: 375 px (CMI, Auditoría y tablas) y Auditoría a 768, 1024, 1280 y 1440 px. En Chromium a **375×812**, la comprobación se limitó a Proyectos y Auditoría. Ambas regiones son alcanzables por Tab, tienen nombre accesible y muestran un contorno sólido azul de 3 px; el orden observado es navegación, controles del filtro y región desplazable. Proyectos: scrollWidth 531 px, clientWidth 341 px, máximo efectivo comprobado 190 px y tabla de 531,45 px. Auditoría: 1351 px, 341 px, máximo efectivo 1010 px y tabla de 1350,58 px. ArrowRight llegó a la región enfocada sin `preventDefault`; la lectura inmediata fue 0, y tras procesarse el desplazamiento nativo avanzó entre 7 y 13 px en las repeticiones. Esto explica el 0 anterior: la lectura fue anterior a la aplicación del scroll nativo del navegador. Shift+Tab desde cada región devolvió foco al enlace anterior “Limpiar”. No se repitieron otras pantallas ni tamaños. No declarar conformidad WCAG.
- [x] **T006** Asegurar y probar 1 superadmin, 3 gerentes, 5 proyectos en las cinco fases y al menos un proyecto verde, amarillo y rojo con las reglas ya definidas de Spec 005.
- [x] **T007** Completar contenido de demostración para todas las pantallas de fase. En MongoDB aislado, `php artisan migrate --seed --force` terminó correctamente; la consulta de datos confirmó en PRY-004 y PRY-005 una captura EVM, cambio rechazado, riesgo alto abierto y lección. PRY-005 también tiene aceptación formal e informe final. `DemoSeeder` usa los servicios integrados de 008/009; `DemoSeederTest` añade aserciones de regresión y pasó en la suite PHPUnit completa de T012.
- [x] **T008** Completar el inventario de MongoDB con `project_closures` y `consolidated_lessons`, contrastado con los modelos y `specs/009-fase-cierre/data-model.md`; actualizar el diagrama y la tabla de `docs/arquitectura.md`.
- [x] **T009** Guías de Superadmin y gerente basadas en flujos implementados, verificadas con sesiones separadas y con capturas enlazadas en `docs/guia-superadmin.md` y `docs/guia-gerente.md`. La guía del gerente ya describe Cierre; no se afirma que esa pantalla tenga captura o auditoría visual propia.
- [x] **T010** Crear guion funcional de demostración y secuencia de participación del equipo en `docs/guion-demo.md`.
- [x] **T011** Actualizar README con estado comprobable de criterios de aceptación, accesos demo y enlaces a guías/auditoría.
- [x] **T012** Se ejecutó en contenedor efímero: Composer instaló desde el lock en una copia bajo `/tmp`, sin scripts ni cambios de dependencias en el proyecto. Versiones: PHP 8.4.28, PHPUnit 11.5.58, Pint 1.32.3, Larastan 3.16.0 / PHPStan 2.4.0. La causa PHPUnit era `registro_riesgos` con `auto=false` en `PhaseTemplateSeeder`; corregido según Spec 006 T005. El PHPDoc de `Risk` documenta atributos MongoDB ya presentes en `$fillable`. **Planificación + Seguimiento:** 60 pruebas, 492 aserciones, PASS. **Suite completa:** 212 pruebas, 1449 aserciones, PASS. Pint aplicó solo formato a los 3 archivos señalados; `pint --test`: 197 archivos, PASS. Larastan: `[OK] No errors`. Validación adicional: `php -l` pasó en los cinco PHP modificados, `vite build` compiló a `/tmp/spec012-vite-validation` y `git diff --check` no encontró errores.

## Resumen

- Completas: 12 (T001–T012).
- Parciales: 0.
- Pendientes/bloqueadas: 0.
- **Avance ponderado: 100 %** — `12 / 12 × 100`.

## Dependencias externas

- Spec 009 ya está integrada en `main`; no bloquea T007 ni T008.
- T007 está validada por la ejecución previa del seeder y su prueba de regresión pasó en la suite PHPUnit completa de T012.
- T012 pasó con las versiones fijadas en el lock dentro del entorno temporal descrito; no se modificaron `composer.json` ni `composer.lock`.
- T005: las dos regiones se desplazan con ArrowRight y permiten volver con Shift+Tab al enlace previo; el 0 inicial fue una lectura inmediata antes de que el navegador aplicara el scroll nativo.

## Reverificación tras el recorrido QA (2026-12-09)

Con los datos demo limpios (PRY-001 a PRY-005) y la app reconstruida, axe-core 4.14.0 (etiquetas WCAG 2.0/2.1 A/AA y 2.2 AA) inyectado en Chromium:

- **Superadmin a 1440 px:** 34 vistas (inicio, proyectos, alta/edición, usuarios, plantillas, auditoría, catálogo CMI, lecciones, estado, ficha/edición/CMI/CMI completo de los 5 proyectos y las 4 vistas de Seguimiento y control): 0 violaciones.
- **Gerente (Ana) a 1440 y 375 px y Superadmin a 375 px:** 0 violaciones salvo una grave: `scrollable-region-focusable` en la tabla «Historial de pasos de fase» de `projects/show.blade.php` (Spec 003), que a 375 px tiene scroll horizontal y no recibe foco. Se informa a su responsable; no se corrige desde esta spec.
- **Corregido aquí:** el bloque de historial del CMI completo usaba `div` con `aria-labelledby` (resultado `incomplete` `aria-prohibited-attr`); ahora es `section`, y axe ya no lo marca.
- **375×812:** ninguna de 18 vistas desborda horizontalmente fuera de las regiones con scroll.
- **Documentación:** README, guías de rol, auditoría UX, guion y arquitectura presentes; todos los enlaces locales resuelven.
- **Validación:** suite completa `OK (224 tests, 1507 assertions)`.

## Correcciones tras el recorrido integral (2026-12-09)

- Formato numérico: las vistas de las Specs 005, 008 y 010 usan el mismo formato que el resto de la app (8,000.00). Las vistas de otras specs no se modificaron; sus hallazgos (ids duplicados, textos con tuteo, fechas ISO, formularios visibles tras cerrar) se informaron a sus responsables.
- Validación: suite completa `OK (227 tests, 1534 assertions)`, Pint `PASS` (201 archivos), PHPStan `[OK] No errors`, `git diff --check` sin errores.
