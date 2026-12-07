# Investigación técnica: Spec 005

## Contexto verificado en el repositorio

- Laravel 12, PHP, MongoDB con `mongodb/laravel-mongodb`, Blade, Tailwind y Vite.
- La arquitectura exige Controller delgado, `ProjectPolicy`, Form Requests cuando hay entrada validable y Services para lógica de negocio; no usa repositorios.
- `Project` ya expone estado, fase, fecha de fin, entregables, transiciones, historial, `visibleTo()`, `daysInCurrentPhase()` y `pendingTransition()`.
- `PhaseService::progress()` proporciona las cinco fases, estados y conteos de entregables obligatorios.
- `DashboardController` carga proyectos visibles y aprobaciones pendientes; `dashboard.blade.php` es el inicio a sustituir.
- El middleware de Spec 011 registra duración HTTP por URI de ruta y Prometheus/Grafana están desplegados. La métrica de histogramas registra duración de petición, no el tiempo de renderizado en navegador.
- `package.json` no incluye Chart.js. La aclaración de 005 sí selecciona Chart.js (MIT) y una tabla de datos al lado.
- La ruta `/proyectos/{project}/cmi` está propuesta en la spec pero aún no existe.

## Decisiones soportadas

1. No persistir KPIs: especificado en la aclaración y consistente con ADR-004.
2. Reutilizar la lógica del motor de fases en vez de recalcular historial y entregables por separado.
3. Usar `Project::visibleTo()` para colecciones del dashboard y `ProjectPolicy::view` para el detalle. El test 403 de gerente ajeno es convención obligatoria.
4. Elegir rojo antes que amarillo según el orden explícito de la tabla; verde solo si ninguna regla aplica.
5. Mantener Chart.js con tabla HTML accesible conforme a la decisión aclarada.
6. No añadir lecturas de artefactos de 004, 006, 007 u 008 que no estén pedidas en los indicadores básicos.

## Aspectos sin definición suficiente

- Semántica exacta de “tras 15 días” en la regla de porcentaje bajo.
- Inclusión del límite temporal de siete días y zona horaria del rechazo reciente.
- Estadístico, ventana y repetición de la medición de <1 segundo en Grafana.
- Si el gráfico requiere `aria-label` además de la tabla textual (la aclaración y FR-003 ofrecen redacciones distintas, ambas admiten tabla).
- La dependencia declarada de 004 no está conectada a un KPI explícito.

Estos puntos se registran como preguntas de planificación; no cambian `spec.md` ni se suplen con requisitos nuevos.
