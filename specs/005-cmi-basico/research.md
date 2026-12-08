# Investigación técnica: Spec 005

## Contexto verificado en el repositorio

- Laravel 12, PHP, MongoDB con `mongodb/laravel-mongodb`, Blade, Tailwind y Vite.
- La arquitectura exige Controller delgado, `ProjectPolicy`, Form Requests cuando hay entrada validable y Services para lógica de negocio; no usa repositorios.
- `Project` ya expone estado, fase, fecha de fin, entregables, transiciones, historial, `visibleTo()`, `daysInCurrentPhase()` y `pendingTransition()`.
- `PhaseService::progress()` proporciona las cinco fases, estados y conteos de entregables obligatorios.
- `DashboardController` integra `ScorecardService`; el inicio muestra los agregados del Superadmin o los proyectos visibles del gerente y conserva las aprobaciones pendientes del Superadmin.
- El middleware de Spec 011 registra duración HTTP por URI de ruta y Prometheus/Grafana están desplegados. La métrica de histogramas registra duración de petición, no el tiempo de renderizado en navegador.
- Chart.js está declarado en `package.json` y `package-lock.json`, se inicializa en `resources/js/app.js` y la distribución conserva una tabla HTML accesible como alternativa.
- La ruta nombrada `projects.scorecard` para `/proyectos/{project}/cmi` existe en `routes/web.php` y la atiende `ScorecardController`.

## Decisiones soportadas

1. No persistir KPIs: especificado en la aclaración y consistente con ADR-004.
2. Reutilizar la lógica del motor de fases en vez de recalcular historial y entregables por separado.
3. Usar `Project::visibleTo()` para colecciones del dashboard y `ProjectPolicy::view` para el detalle. El test 403 de gerente ajeno es convención obligatoria.
4. Elegir rojo antes que amarillo según el orden explícito de la tabla; verde solo si ninguna regla aplica.
5. Mantener Chart.js con tabla HTML accesible conforme a la decisión aclarada.
6. No añadir lecturas de artefactos de 004, 006, 007 u 008 que no estén pedidas en los indicadores básicos.
7. Activar la alerta por menos del 50 % de entregables obligatorios desde el día 15 inclusive (`>= 15` días), según decisión aprobada por Camilo el 2026-12-07.
8. Considerar reciente un rechazo cuando `decided_at >= now()->subDays(7)`, incluido el instante límite y usando `America/Guayaquil`, según decisión aprobada por Camilo el 2026-12-07.

## Resolución aprobada de SC-002

- El 2026-12-08 se aprobó medir p95 HTTP de `GET /` en la ventana Prometheus de 1 minuto, tras 10 calentamientos, con 100 solicitudes secuenciales medidas, exactamente cinco proyectos demo, sesión Superadmin y todas las respuestas HTTP 200 dentro de la ventana; umbral estricto `< 1 s`. T021 lo verificó en Grafana. Evidencia: `evidence/T021-grafana-2026-12-08.json`.

T002 comprobó que los entregables de Inicio de 004 llegan al CMI a través de `Project` y `PhaseService`; la Spec 005 no exige un KPI adicional ni acceso directo a los modelos de 004. La vista usa tabla y `aria-label`, conforme a las alternativas ya expresadas en FR-003. Ninguno de estos hechos cambia los criterios de aceptación.
