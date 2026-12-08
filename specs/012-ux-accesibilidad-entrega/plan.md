# Plan de implementación: Spec 012 — UX, accesibilidad y entrega

## Alcance

La Spec audita las interfaces ya existentes, corrige incumplimientos de severidad alta, mejora la demostración, y finaliza documentación y material de demo. No sustituye las especificaciones dueñas de Inicio (004), Planificación (006), Ejecución (007), Seguimiento (008), Cierre (009), CMI (005/010) ni Observabilidad (011).

## Orden de trabajo y estado

1. **Inventario de contratos y dependencias (T001):** contrastar `prompt.md`, la Spec 012, los estados reales de 004–011, las vistas y los servicios existentes.
2. **Accesibilidad automatizable desde código (T003):** conservar los componentes existentes de salto al contenido, etiquetas, foco y estados; corregir referencias ARIA vacías y objetivos menores de 24 px. Añadir pruebas de renderizado.
3. **Demo reproducible (T006–T007):** conservar las cuentas y las cinco fases existentes. Derivar colores mediante `ScorecardService::health()` y reglas de 005; sembrar artefactos de 008 y 009 por sus servicios existentes, sin duplicar reglas.
4. **Auditoría UX y WCAG (T002, T004–T005):** inspección visual, 16 escaneos axe, Lighthouse del login, capturas y comprobaciones manuales de teclado/responsive. T005 está completa según el alcance registrado en `tasks.md`: se reutilizó la evidencia existente y se comprobaron los puntos pendientes, incluidas las regiones desplazables de Proyectos y Auditoría a 375×812. Las limitaciones observadas se describen en `docs/auditoria-ux.md`; completar T005 no equivale a declarar conformidad WCAG.
5. **Entrega documental (T008–T011):** inventario arquitectónico contrastado con modelos y contratos de 009, guías y guion actualizados. La evidencia visual de Cierre se mantiene explícitamente fuera de la auditoría ejecutada.
6. **Validación (T012):** completa en un contenedor efímero con dependencias instaladas desde `composer.lock` en una copia temporal. PHPUnit, Pint, Larastan, `php -l`, Vite y `git diff --check` pasaron según las versiones, comandos y resultados consignados en `tasks.md`.

## Límites

- No se duplican reglas ni servicios de otras Specs.
- `DemoSeeder` es el punto de extensión explícito de 012; la salud demo consume la regla existente de 005, sin umbrales nuevos.
- El único cambio a un componente compartido se justifica por WCAG: la relación accesible label/error del control se corrige sin cambiar su contrato de datos.
- No se modifica `PhaseTemplateSeeder.php` ni contratos de fases. La revisión T005 sí requirió añadir a `routes/web.php` las rutas de Seguimiento que la vista autenticada ya enlazaba pero que faltaban.
- Spec 009 está integrada; la falta de captura/auditoría visual de Cierre no se presenta como validación WCAG de esa pantalla.

## Criterios de salida

T002/T004 cuentan con evidencia de pantallas reales, capturas y escaneo automático sin errores críticos/graves; Cierre no fue una de las vistas auditadas. T005 está completa para las comprobaciones descritas en `tasks.md`, incluida la navegación por teclado en las dos regiones desplazables a 375×812; no se afirma conformidad WCAG completa. T008 está actualizado con los modelos de 009. T007 se validó mediante la ejecución del seeder en MongoDB aislado y la prueba de regresión incluida en la suite completa. T012 está completa: PHPUnit, Pint y Larastan, además de `php -l`, Vite y `git diff --check`, pasaron en el entorno temporal descrito en `tasks.md`.
