# Quickstart: spec 011

## Ver el panel en local
```bash
docker compose up -d --build
# Generar tráfico (opcional, requiere k6 o Docker):
docker run --rm --network host -v "$PWD/observability/k6:/scripts" grafana/k6 run -e BASE_URL=http://localhost:8000 /scripts/smoke-load.js
```
- Métricas en bruto: http://localhost:8000/metrics
- Prometheus: http://localhost:9090 → *Status → Targets* (`pmbok-app` debe estar UP) · *Alerts* (3 reglas)
- Grafana: http://localhost:3000/d/gestor-pmbok (admin / admin)

## Qué mirar en el video
1. El comentario del PR: sección 4 (tabla de métricas con umbrales) y sección 5 (artefacto `observability-report` con `grafana-panel.png`, `metrics.json` y `k6-summary.json`).
2. El panel de Grafana con los 4 indicadores (p95, errores, RPS y memoria) y la barra de proyectos por fase.
3. Prometheus → Alerts: `TasaDeErroresAlta`, `LatenciaP95Alta` y `AplicacionCaida`.

## Despliegue en un servidor (opcional)
```bash
# En el servidor, con Docker instalado:
docker login ghcr.io
export APP_KEY=base64:...   # php artisan key:generate --show
docker compose pull && docker compose up -d
```
Cambia `image:` del servicio `app` por `ghcr.io/Camello15/pmbok-gestor-proyectos:latest`, quita `build:` y define `METRICS_TOKEN` (y el mismo token en `prometheus.yml`).
