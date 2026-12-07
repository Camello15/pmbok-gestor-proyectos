"""Genera el comentario automático del PR (prompt.md §7.5, specs 001 y 011).

Lee los resultados de los jobs desde variables de entorno y escribe Markdown en stdout.
"""
import json
import os

env = os.environ.get


def icon(ok):
    return "✅" if ok else "❌"


def outcome(value):
    return {"success": "✅ correcto", "failure": "❌ con errores", "skipped": "⏭️ omitido"}.get(value or "", "⚪ sin datos")


def fmt(value, kind):
    if value is None:
        return "sin datos"
    if kind == "ms":
        return f"{value * 1000:.0f} ms"
    if kind == "pct":
        return f"{value * 100:.2f} %"
    if kind == "rps":
        return f"{value:.1f} req/s"
    if kind == "mb":
        return f"{value / 1024 / 1024:.1f} MB"
    return f"{value:.0f}"


run_url = env("RUN_URL", "")
sha = (env("SHA") or "")[:7]

coverage = env("COVERAGE") or ""
coverage_txt = f"{coverage} %" if coverage else "sin datos"
coverage_ok = bool(coverage) and float(coverage) >= 80

sonar = env("SONAR_STATUS") or "sin datos"
sonar_url = env("SONAR_URL") or ""
sonar_txt = {
    "OK": "✅ Aprobado",
    "ERROR": "❌ No aprobado (merge bloqueado)",
    "NO_CONFIGURADO": "⚠️ No configurado (falta el secreto `SONAR_TOKEN`)",
}.get(sonar, f"⚪ {sonar}")
if sonar_url:
    sonar_txt += f" · [ver detalle]({sonar_url})"

try:
    metrics = json.loads(env("METRICS") or "{}")
except json.JSONDecodeError:
    metrics = {}

p95 = metrics.get("latency_p95_s")
err = metrics.get("error_rate")

lines = [
    "## 🤖 Resultado del pipeline de calidad",
    f"Commit `{sha}` · [ejecución completa]({run_url})",
    "",
    "### 1. Build y análisis estático",
    f"- Laravel Pint: {outcome(env('PINT'))}",
    f"- Larastan: {outcome(env('PHPSTAN'))}",
    "",
    "### 2. Tests",
    f"- Resultado: {outcome(env('TESTS_OUTCOME'))} — {env('TESTS_SUMMARY') or 'sin datos'}",
    f"- Cobertura de líneas: **{coverage_txt}** {icon(coverage_ok)} (mínimo 80 % en Services y Policies)",
    "",
    "### 3. SonarQube",
    f"- Quality Gate: {sonar_txt}",
    "",
    "### 4. Monitoreo (Prometheus · prueba de carga k6 de 45 s)",
    "| Métrica | Valor | Umbral |",
    "|---|---|---|",
    f"| Latencia p95 | {fmt(p95, 'ms')} | {icon(p95 is not None and p95 < 1)} < 1000 ms |",
    f"| Tasa de errores 5xx | {fmt(err, 'pct')} | {icon(err is not None and err < 0.05)} < 5 % |",
    f"| Peticiones por segundo | {fmt(metrics.get('rps'), 'rps')} | — |",
    f"| Memoria pico PHP | {fmt(metrics.get('memory_peak_bytes'), 'mb')} | — |",
    f"| Peticiones atendidas | {fmt(metrics.get('requests_total'), 'int')} | — |",
    f"- Prueba de carga k6: {outcome(env('K6_OUTCOME'))}",
    "",
    "### 5. Panel de Grafana",
    f"Captura del panel `Gestor PMBOK · Aplicación` y métricas en bruto en el artefacto **observability-report** de la [ejecución]({run_url}).",
    "En local: `docker compose up -d` y abre http://localhost:3000/d/gestor-pmbok.",
]

print("\n".join(lines))
