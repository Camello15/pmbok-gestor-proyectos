# Especificación: Auditoría de UX y accesibilidad, demo y documentación

**Rama:** `012-ux-accesibilidad-entrega` · **Responsable:** Bryan Villa · **Iteración:** 4 · **Depende de:** 009, 010, 011
**Estado:** T005 y T012 están completas con las comprobaciones y validaciones registradas en `tasks.md` y `research.md`. En T005 se verificaron los recorridos y acciones de teclado descritos allí, incluidos scroll con ArrowRight y retorno con Shift+Tab en Proyectos y Auditoría a 375×812. Esto no declara conformidad WCAG completa.
**Avance actual:** 12 de 12 tareas completas (100 %). El alcance, las limitaciones y la evidencia ejecutada se detallan en `tasks.md`, `research.md` y `docs/auditoria-ux.md`.
**Entrada:** "Antes de la entrega final necesitamos garantizar que la aplicación es fácil de usar y accesible…" (plan.md §4, spec 012)

## Escenarios de usuario y pruebas

### Historia 1 · Auditoría de las heurísticas de Nielsen (P1)
1. **Dado** cada pantalla principal, **cuando** se evalúa con las 10 heurísticas, **entonces** se documenta cada hallazgo (heurística, severidad 0-4, pantalla, captura, corrección) en `docs/auditoria-ux.md`, y se corrigen todos los de severidad ≥ 3.

### Historia 2 · WCAG 2.2 AA (P1)
1. **Dado** las pantallas principales, **cuando** se ejecuta una revisión automática (axe-core o Lighthouse), **entonces** no hay errores críticos ni graves.
2. **Dado** una revisión manual, **entonces** se verifica: navegación completa solo con teclado, foco visible, orden de foco lógico, contraste ≥ 4,5:1, etiquetas en los formularios, errores anunciados, tamaño de los objetivos táctiles ≥ 24 px (criterio 2.5.8, nuevo en 2.2) y que el foco no quede oculto (2.4.11).
3. Opcional recomendado: añadir la revisión con axe al pipeline (job nuevo en `ci.yml`, con su línea en el comentario del PR).

### Historia 3 · Datos de demostración completos (P1)
1. **Dado** `docker compose up`, **entonces** existen 1 superadmin, 3 gerentes y 5 proyectos en distintas fases **y estados de salud** (al menos uno verde, uno amarillo y uno rojo), con datos en todas las pantallas de fase. Ampliar `database/seeders/DemoSeeder.php` (ya crea usuarios, proyectos y pasos de fase).

### Historia 4 · Documentación final (P1)
1. README final (ya existe la base: instalación, Docker Compose, variables de entorno).
2. Diagrama de arquitectura y modelo de datos de MongoDB completos (`docs/arquitectura.md` ya tiene la base de las specs 001-003 y 011).
3. Guía breve de uso por rol (`docs/guia-superadmin.md`, `docs/guia-gerente.md`) con capturas.
4. Usuarios de prueba documentados.

## Requisitos funcionales
- **FR-001:** Informe de auditoría UX con hallazgos y correcciones.
- **FR-002:** Cero errores críticos de accesibilidad automática.
- **FR-003:** Seeder de demo completo.
- **FR-004:** Documentación de §9 de prompt.md completa.

## Criterios de éxito
- **SC-001:** La demo se levanta con un comando y muestra todos los estados.
- **SC-002:** Todos los criterios de aceptación de prompt.md §8 marcados en el README.

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Herramienta automática? → R: `@axe-core/cli` o Lighthouse CI contra el entorno efímero del job `observability` (ya levanta la app con datos demo).
- P: ¿Quién prepara el video? → R: Los tres; esta spec deja el guion de la demo en `docs/guion-demo.md`.

## Notas para `/speckit.plan`
- Skill `modern-web-guidance` (guías de accesibilidad, formularios y tablas).
- Revisar los componentes existentes: `components/field.blade.php`, `components/phase-stepper.blade.php`, `layouts/app.blade.php` (ya tienen etiquetas, `aria-*`, enlace para saltar al contenido y foco visible).
