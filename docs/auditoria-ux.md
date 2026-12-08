# Auditoría de UX y accesibilidad

**Fecha:** 2026-12-08 · **Alcance observado:** Chrome 158 en un entorno temporal. La auditoría visual inicial se hizo a 1440×1000; la evidencia responsive previa cubre 375 px y Auditoría a 768, 1024, 1280 y 1440 px. Las comprobaciones finales de teclado en regiones desplazables de Proyectos y Auditoría se hicieron a 375×812. Se recorrieron login/recuperación/errores, dashboard y vistas de Superadmin, lista y cinco fichas de proyectos en fases distintas, usuarios/plantillas/auditoría, CMI del proyecto, y dashboard/lista de gerente. Capturas y salida axe reproducible en [`docs/evidencia/spec012`](evidencia/spec012/). No es estudio con usuarios ni declaración de conformidad WCAG; no se usó lector de pantalla ni se atribuye revisión responsive adicional a otras pantallas.

## Heurísticas de Nielsen

Escala de la Spec: 0 = sin problema observado, 1 = cosmético, 2 = menor, 3 = grave, 4 = crítico.

| # | Heurística | Pantalla revisada | Hallazgo y severidad | Captura/evidencia | Resultado |
|---:|---|---|---|---|---|
| 1 | Visibilidad del estado | Dashboards, fichas, login y CMI | Estados, mensajes, fases y cobertura aparecen como texto visible (0). | [Dashboard](evidencia/spec012/04-superadmin-dashboard.png), [CMI](evidencia/spec012/08-superadmin-project-cmi.png) | Sin correcciones adicionales. |
| 2 | Correspondencia con el mundo real | Navegación, proyectos y formularios | Etiquetas en español y vocabulario del dominio reconocible (0). | [Lista de proyectos](evidencia/spec012/06-superadmin-projects.png), [dashboard gerente](evidencia/spec012/09-manager-dashboard.png) | Evaluación heurística; no entrevista con usuarios. |
| 3 | Control y libertad | Login, navegación y fichas | Skip link enfoca contenido principal; hay enlaces de retorno/filtros visibles (0). No se probaron todas las confirmaciones de acciones. | [Foco/skip](evidencia/spec012/01-login-focus-skip.png), [ficha](evidencia/spec012/07-superadmin-project-1.png) | Recorrido representativo. |
| 4 | Consistencia y estándares | Navegación, tarjetas y formularios | Se conserva el patrón de navegación, campos y botones en las pantallas revisadas (0). | [Superadmin](evidencia/spec012/04-superadmin-dashboard.png), [gerente](evidencia/spec012/09-manager-dashboard.png) | Sin hallazgo mayor observado. |
| 5 | Prevención de errores | Login | `autofocus` omitía el skip link y la validación mostraba claves internas: severidad 2 (menor). | [Error de login](evidencia/spec012/03-login-error.png) | Retirado `autofocus`; añadido texto español y prueba de regresión. |
| 6 | Reconocimiento mejor que recuerdo | Menú, tablas y formularios | Menú con nombres, etiquetas de campo y encabezados de tabla visibles (0). | [Proyectos](evidencia/spec012/06-superadmin-projects.png), [usuarios](evidencia/spec012/08-admin-1.png) | Sin hallazgo mayor. |
| 7 | Flexibilidad y eficiencia | Filtros y vistas | Filtros localizables y navegación consistente. Auditoría responsive existente: 375 px y Auditoría a 768, 1024, 1280 y 1440 px; sin severidad asignada. | [Plantillas](evidencia/spec012/08-admin-2.png), [auditoría](evidencia/spec012/08-admin-3.png) | Las comprobaciones documentadas no cubren todas las pantallas ni tamaños. |
| 8 | Diseño estético y minimalista | Dashboard, lista y CMI | Jerarquía de encabezados/tarjetas legible; tabla CMI densa pero legible en escritorio: severidad 1 (cosmética). | [Dashboard](evidencia/spec012/04-superadmin-dashboard.png), [CMI](evidencia/spec012/08-superadmin-project-cmi.png) | Sin cambios de alcance en otras Specs. |
| 9 | Reconocer/recuperarse de errores | Validación de login | Alerta general y mensajes de campo aparecen en español y se relacionan con el control (0 tras la corrección). | [Error de login](evidencia/spec012/03-login-error.png) | Prueba valida etiqueta, error y `aria-describedby`; lector de pantalla no ejecutado. |
| 10 | Ayuda y documentación | Guías por rol | Guías de Superadmin y gerente describen los flujos implementados, incluido Cierre. | [Guía Superadmin](guia-superadmin.md), [guía gerente](guia-gerente.md) | T009 cubierto; esto no afirma que Cierre tenga auditoría visual propia. |

No se observó hallazgo con severidad ≥3. Las capturas reflejan pantallas existentes, no prototipos. La revisión no representa pruebas con usuarios ni un análisis responsive de todas las pantallas.

## WCAG 2.2 AA — evidencias y límites

| Criterio | Evidencia y resultado |
|---|---|
| 2.4.1 Saltar bloques | Primer Tab en login muestra “Saltar al contenido” (164×40 px); Enter enfoca `main#contenido`. Ver `manual-a11y-results.json` y captura `01`. |
| 2.4.7/2.4.11 Foco visible/no oculto | Skip link, main y las regiones de tabla enfocadas muestran contorno de 3 px. Se comprobó el orden secuencial y Shift+Tab en las regiones de tabla descritos abajo. |
| 3.3.1/3.3.2 Errores y etiquetas | Login muestra labels, errores en español, `aria-invalid`, asociación `aria-describedby` y `role=alert`; prueba Feature cubre estas relaciones. Sin lector de pantalla. |
| 2.5.8 Tamaño de objetivo | Navegación tiene mínimo de 24 px; casilla de sesión se amplió a 24×24 y enlace de recuperación a 24 px. Los enlaces de texto restantes figuran en el JSON para valorar la excepción de espaciado del criterio. |
| 1.4.3 Contraste | axe no detectó fallos de contraste en las vistas escaneadas; Lighthouse login marca `color-contrast` aprobado. |
| axe-core | 16 vistas; 374 reglas aprobadas acumuladas; 0 violaciones, 0 críticas, 0 graves. Una regla queda `incomplete` en CMI y exige juicio manual; está anotada en JSON. |
| Lighthouse | Accesibilidad login: 100/100 (`lighthouse-login.json`). El resultado aplica solo a esa URL y ejecución. |

Las herramientas fueron temporales bajo `/tmp`; no se añadieron dependencias al repositorio. Un resultado automático limpio no demuestra por sí solo conformidad WCAG. T005 está completa para los flujos y viewports descritos en esta auditoría y en `specs/012-ux-accesibilidad-entrega/tasks.md`; ese estado no equivale a una afirmación de conformidad WCAG completa.

### Revisión de teclado autenticada

La evidencia anterior de `manual-a11y-results.json` conserva el primer Tab en login (skip link visible de 164×40 px, contorno de 3 px) y Enter hasta `main#contenido`. Se reutilizó sin repetir esa prueba ni las capturas visuales. Una secuencia de Tab en Chromium a **1440×1000** recorrió hasta cerrar el ciclo en 8 flujos: Superadmin (inicio, lista de proyectos, usuarios, plantillas de fase y auditoría) y gerente (inicio, lista de proyectos y ficha PRY-001). En los elementos interactivos registrados, el navegador reportó `:focus-visible`; todos fueron visibles y quedaron dentro del viewport tras el desplazamiento automático. La secuencia alcanzó enlaces, botones, filtros, campos y controles, incluidos campos de texto y fecha, selects y casillas.

El CMI del proyecto PRY-001 se comprobó aparte a **375×812**. Tab alcanzó el skip link, navegación, cierre de sesión, exportaciones y los dos campos de fecha; el ciclo cerró y cada objetivo interactivo tenía foco visible y estaba en el viewport. No se detectó en esa vista una región con overflow desplazable.

La comprobación puntual confirmó el primer Tab autenticado en el skip link, Enter hasta `main#contenido`, activación de `Proyectos` con Enter y envío del filtro GET con Enter (`?q=PRY-001&phase=&status=&manager_id=`). El orden observado fue skip link, marca/navegación, controles del filtro y región desplazable, conforme al orden del DOM. Se reutilizaron las secuencias existentes de ambos roles. La comprobación adicional se limitó a Proyectos y Auditoría a **375×812**: ambas regiones son alcanzables con Tab, tienen nombre accesible y muestran al enfocarse un contorno sólido azul de 3 px. Proyectos tiene scrollWidth 531 px, clientWidth 341 px, máximo efectivo verificado al desplazar al extremo 190 px y tabla de 531,45 px; Auditoría, 1351 px, 341 px, máximo efectivo 1010 px y tabla de 1350,58 px. ArrowRight se envió mientras cada región tenía el foco (`target=true`, `defaultPrevented=false`). La lectura inmediata de `scrollLeft` fue 0; una lectura posterior mostró movimiento de entre 7 y 13 px. El 0 reportado anteriormente se debió a consultar el valor antes de que Chromium aplicara el desplazamiento nativo tras el evento. Shift+Tab desde ambas regiones devolvió foco al enlace secuencial anterior “Limpiar”. No se repitieron otras pantallas ni tamaños. Los tamaños **375, 768, 1024, 1280 y 1440 px** conservan la evidencia responsive previa de Auditoría; la prueba nueva de primer foco/activación se hizo a 1440×1000, y el ciclo móvil de CMI a 375×812. No se interpreta esta instrumentación como conformidad WCAG.

## Evidencia visual

Capturas verificadas de login/foco/error, recuperación, dashboards de ambos roles, lista de proyectos, cinco fichas, CMI y las tres pantallas administrativas en `docs/evidencia/spec012/`. El resultado axe es `manual-a11y-results.json`; Lighthouse es `lighthouse-login.json`. Spec 009 ya está implementada; la pantalla de Cierre todavía no se incluyó en las capturas ni en las 16 vistas de axe.
