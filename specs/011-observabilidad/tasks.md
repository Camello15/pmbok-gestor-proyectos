# Tareas: spec 011 · Observabilidad

## Fase 1 · Instrumentación de la aplicación
- [X] T001 Tests `MetricsServiceTest` y `StatusAndMetricsTest` (métricas, token) — escritos antes
- [X] T002 `config/metrics.php` y `CollectorRegistry` en `AppServiceProvider` (APCng o InMemory)
- [X] T003 `MetricsService` (técnicas y de negocio)
- [X] T004 Middleware global `RecordPrometheusMetrics` (patrón de ruta, a prueba de fallos)
- [X] T005 `MetricsController` con token opcional y ruta `/metrics`

## Fase 2 · Historia 2 · Panel (P1)
- [X] T006 [P] `observability/prometheus/prometheus.yml`
- [X] T007 [P] Provisionado de Grafana (datasource + dashboards) y `gestor-pmbok.json` con 7 paneles
- [X] T008 Servicios prometheus y grafana en `docker-compose.yml`; APCu en la imagen

## Fase 3 · Historia 1 · Métricas en el PR (P1)
- [X] T009 Script de carga `observability/k6/smoke-load.js`
- [X] T010 `docker-compose.ci.yml` (healthchecks, renderer, límite de login alto)
- [X] T011 `.github/scripts/prometheus_metrics.py`
- [X] T012 Job `observability` de `ci.yml` (entorno efímero, k6, consultas, captura, artefacto)
- [X] T013 Sección de monitoreo en `pr_comment.py`

## Fase 4 · Historia 3 · Producción (P2)
- [X] T014 `observability/prometheus/alerts.yml` (3 alertas)
- [X] T015 `.github/workflows/cd.yml` (imagen en GHCR al hacer merge)
- [ ] T016 **Opcional:** Alertmanager con notificación por correo o Slack
