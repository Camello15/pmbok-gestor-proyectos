# Especificación: Monitoreo con Prometheus y Grafana en CI/CD

**Rama:** `011-observabilidad` · **Responsable:** Camilo Velepucha · **Iteración:** 4 (adelantada: solo depende de 001 y 003) · **Estado:** Implementada
**Entrada:** "Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción…" (plan.md §4, spec 011)

## Escenarios de usuario y pruebas

### Historia 1 · Métricas de rendimiento en cada PR (P1)
Como revisor de un PR quiero ver cómo se comporta la aplicación bajo carga para detectar regresiones de rendimiento antes del merge.
1. **Dado** un PR, **cuando** termina el pipeline, **entonces** el comentario incluye la latencia p95, la tasa de errores, las peticiones por segundo y la memoria, cada una con su umbral.
2. **Dado** un PR, **cuando** termina el pipeline, **entonces** hay una captura del panel de monitoreo y las métricas en bruto disponibles como artefacto, enlazadas desde el comentario.

### Historia 2 · Panel de monitoreo (P1)
1. **Dado** el entorno local o de producción, **cuando** se abre el panel, **entonces** se ven en tiempo real la latencia p95, los errores, las peticiones por segundo, la memoria y los proyectos activos por fase.
2. **Dado** el panel versionado en el repositorio, **cuando** se levanta el entorno, **entonces** se carga solo, sin configurarlo a mano.

### Historia 3 · Alertas en producción (P2)
1. **Dado** que la tasa de errores 5xx supera el 5 % durante 5 minutos, **entonces** se dispara la alerta `TasaDeErroresAlta`.
2. **Dado** que la latencia p95 supera 1 s durante 5 minutos, **entonces** se dispara `LatenciaP95Alta`.
3. **Dado** que la aplicación deja de exponer métricas durante 1 minuto, **entonces** se dispara `AplicacionCaida`.

### Casos límite
- Si la prueba de carga o la captura fallan, el comentario lo indica y muestra "sin datos", pero no oculta el resto de resultados.
- La ruta `/metrics` no se mide a sí misma.
- Las etiquetas usan el patrón de la ruta (`proyectos/{project}`) y no la URL concreta, para evitar una explosión de series.
- Un fallo al registrar métricas nunca rompe una petición de negocio.

## Requisitos funcionales
- **FR-001:** La aplicación expone métricas en formato Prometheus: peticiones por método, ruta y estado; histograma de latencia; memoria pico; proyectos por fase y estado.
- **FR-002:** El endpoint de métricas puede protegerse con un token.
- **FR-003:** En cada PR se levanta un entorno temporal, se ejecuta una prueba de carga de unos 45 s y se recogen las métricas.
- **FR-004:** El comentario del PR (spec 001) se amplía con las métricas y el enlace a la captura del panel.
- **FR-005:** El panel y las alertas están versionados en el repositorio.
- **FR-006:** Al hacer merge en `main` se construye y publica la imagen de la aplicación.

## Criterios de éxito
- **SC-001:** El 100 % de los PR muestra las 4 métricas clave o "sin datos" con el motivo en el log.
- **SC-002:** El panel está disponible en menos de 1 minuto tras `docker compose up`.
- **SC-003:** En la demo, la latencia p95 es inferior a 1 s y la tasa de errores inferior al 5 % con 10 usuarios concurrentes.

## Aclaraciones
### Sesión 2026-12-06
- P: ¿Herramienta de carga? → R: k6 (script versionado en `observability/k6/`).
- P: ¿Dónde se publica la captura? → R: Como artefacto de la ejecución de Actions (GitHub no permite incrustar imágenes de artefactos en comentarios sin un hosting externo).
- P: ¿"Despliegue en producción"? → R: El pipeline publica la imagen en GHCR; el despliegue al hosting que elija el equipo (VPS con `docker compose`) está documentado en quickstart.md. En el contexto académico, la "producción" es el entorno de Docker Compose de la demo.
