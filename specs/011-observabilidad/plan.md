# Plan de implementación: Observabilidad

**Rama:** `011-observabilidad` · **Spec:** [spec.md](spec.md)

## Arquitectura
```mermaid
flowchart LR
  subgraph App[Contenedor app]
    MW[Middleware RecordPrometheusMetrics] --> REG[(CollectorRegistry<br/>APCu)]
    EP[/metrics<br/>MetricsController/] --> REG
    EP --> DB[(MongoDB:<br/>proyectos por fase)]
  end
  K6[k6: 10 usuarios, 45 s] --> App
  P[Prometheus<br/>scrape cada 5 s<br/>alerts.yml] --> EP
  G[Grafana<br/>panel provisionado] --> P
  R[grafana-image-renderer] --> G
  CI[Job observability] -->|API de consultas| P
  CI -->|/render| G
  CI --> C[Comentario del PR]
```

## Decisiones
| Tema | Decisión | Alternativa descartada |
|---|---|---|
| Cliente de métricas | `promphp/prometheus_client_php` (`APCng`) | OpenTelemetry: más complejo para un MVC simple |
| Almacenamiento entre peticiones | APCu en un único proceso (`artisan serve`) | Redis: otro servicio más |
| Tests | Adaptador `InMemory` (`METRICS_STORAGE=memory`) | — |
| Métricas de negocio | Gauge `pmbok_projects{phase,status}` calculado en cada scrape | Contadores en los servicios: se desincronizan |
| Etiqueta de ruta | `Route::uri()` | URL concreta: cardinalidad sin límite |
| Captura | `grafana-image-renderer` y `/render/d/gestor-pmbok` | Captura con Playwright: más lento |

## Métricas
| Métrica | Tipo | Etiquetas |
|---|---|---|
| `pmbok_http_requests_total` | counter | method, route, status |
| `pmbok_http_request_duration_seconds` | histogram (5 ms … 5 s) | method, route |
| `pmbok_php_memory_peak_bytes` | gauge | — |
| `pmbok_projects` | gauge | phase, status |

## Consultas del comentario (`.github/scripts/prometheus_metrics.py`)
- p95: `histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[1m])))`
- Errores: `sum(rate(...{status=~"5.."}[1m])) / sum(rate(...[1m]))`
- RPS: `sum(rate(pmbok_http_requests_total[1m]))`
- Memoria: `max(pmbok_php_memory_peak_bytes)`

## Archivos
`config/metrics.php`, `app/Services/MetricsService.php`, `app/Http/Middleware/RecordPrometheusMetrics.php`, `app/Http/Controllers/MetricsController.php`, `observability/**`, `docker-compose.ci.yml`, job `observability` de `ci.yml`, `.github/workflows/cd.yml`.

## Comprobación de la constitución
V (calidad continua) ✅ · VII (dependencias justificadas: una sola librería) ✅ · IV (tests `MetricsServiceTest` y `StatusAndMetricsTest`) ✅
