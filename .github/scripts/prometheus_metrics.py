"""Consulta a Prometheus las métricas clave tras la prueba de carga (spec 011).

Uso: python3 prometheus_metrics.py http://localhost:9090 > metrics.json
"""
import json
import sys
import urllib.parse
import urllib.request

WINDOW = "1m"

QUERIES = {
    "latency_p95_s": f"histogram_quantile(0.95, sum by (le) (rate(pmbok_http_request_duration_seconds_bucket[{WINDOW}])))",
    "error_rate": f'(sum(rate(pmbok_http_requests_total{{status=~"5.."}}[{WINDOW}])) or vector(0)) / clamp_min(sum(rate(pmbok_http_requests_total[{WINDOW}])), 1e-9)',
    "rps": f"sum(rate(pmbok_http_requests_total[{WINDOW}]))",
    "memory_peak_bytes": "max(pmbok_php_memory_peak_bytes)",
    "requests_total": "sum(pmbok_http_requests_total)",
}


def query(base, expr):
    url = f"{base}/api/v1/query?" + urllib.parse.urlencode({"query": expr})
    try:
        with urllib.request.urlopen(url, timeout=10) as res:
            data = json.load(res)
        result = data["data"]["result"]
        if not result:
            return None
        value = float(result[0]["value"][1])
        return None if value != value else value  # NaN -> None
    except Exception:  # noqa: BLE001 - un fallo de consulta no debe romper el comentario
        return None


if __name__ == "__main__":
    base = sys.argv[1].rstrip("/")
    print(json.dumps({name: query(base, expr) for name, expr in QUERIES.items()}))
