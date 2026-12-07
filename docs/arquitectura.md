# Arquitectura y decisiones arquitectónicas

## Vista general
```mermaid
flowchart TB
  U[Navegador<br/>Superadmin / Gerente] -->|HTTP| R[Rutas web.php<br/>middleware auth, role, métricas]
  subgraph Laravel 12 MVC
    R --> C[Controllers delgados]
    C --> FR[Form Requests<br/>validación]
    C --> P[Policies<br/>aislamiento por proyecto]
    C --> S[Services<br/>Project, Phase, User, Audit, Metrics…]
    S --> M[Modelos Eloquent<br/>laravel-mongodb]
    C --> V[Vistas Blade + Tailwind]
  end
  M --> DB[(MongoDB 7)]
  S --> A[(audit_logs)]
  PR[Prometheus] -->|/metrics| R
  G[Grafana] --> PR
  GH[GitHub Actions<br/>Pint · Larastan · PHPUnit · SonarQube · k6] -.-> Laravel 12 MVC
```

## Registro de decisiones (ADR)

### ADR-001 · Laravel 12 con MVC "simple"
- **Contexto:** equipo de 3 estudiantes, 12 specs, plazo académico, prompt.md §6 exige Laravel MVC.
- **Decisión:** MVC clásico con cuatro piezas por funcionalidad: **Controller delgado** (orquesta) → **Form Request** (valida) → **Policy** (autoriza) → **Service** (reglas de negocio). Sin repositorios, CQRS ni microservicios.
- **Por qué:** cada pieza tiene un lugar fijo, así los tres integrantes escriben código homogéneo y el que revisa sabe dónde buscar. Los Services se prueban sin HTTP (cobertura ≥ 80 % exigida en la constitución).
- **Consecuencias:** monolito desplegable como un solo contenedor. Si el sistema creciera, los Services serían la frontera natural para extraer módulos.

### ADR-002 · MongoDB como base de datos
- **Contexto:** exigido por prompt.md §6. Los proyectos tienen estructuras variables por enfoque (predictivo, ágil o híbrido).
- **Decisión:** `mongodb/laravel-mongodb` 5.x. **Embebemos** lo pequeño que siempre se lee con el proyecto (entregables, pasos de fase, historial de fases) y **referenciamos** lo que crece o tiene ciclo de vida propio (auditoría, artefactos de cada fase, horas, tareas).
- **Por qué:** el cambio de fase es una única escritura atómica de un documento (no hacen falta transacciones). Los artefactos grandes en colecciones aparte evitan el límite de 16 MB y permiten índices propios.
- **Consecuencias:** sin claves foráneas; la integridad la garantizan los Services y los tests. Sesiones, caché y tokens de contraseña en ficheros o caché (no hay tablas SQL).

### ADR-003 · Puertas de fase (phase gates) con aprobación de la PMO
- **Decisión:** el gerente completa los entregables obligatorios y *solicita*; el Superadmin *aprueba o rechaza* con comentario. El motor (`PhaseService`) es genérico y las specs de fase solo llaman a `completeDeliverable()`.
- **Por qué:** cumple el "flujo estricto" de prompt.md §3, separa funciones (nadie aprueba su propio trabajo) y desacopla las 5 fases del motor.

### ADR-004 · CMI como servicio de cálculo y no como datos guardados
- **Decisión (specs 005 y 010):** los KPIs se calculan en un `ScorecardService` a partir de los datos operativos; solo se guardan **instantáneas** periódicas para las tendencias. Las 4 perspectivas del Balanced Scorecard se mapean a los dominios de desempeño del PMBOK 7 (Financiera ↔ Medición; Cliente ↔ Interesados y Entrega; Procesos ↔ Trabajo del proyecto, Planificación e Incertidumbre; Aprendizaje ↔ Equipo).
- **Por qué:** una sola fuente de verdad: lo que se ve en el CMI, en la exportación y en Grafana sale del mismo servicio.

### ADR-005 · Calidad y observabilidad integradas en el PR
- **Decisión:** el pipeline de cada PR ejecuta análisis estático, tests, SonarQube (Quality Gate bloqueante) y una prueba de carga con Prometheus y Grafana, y lo resume en un comentario fijo.
- **Por qué:** el revisor decide con datos (cobertura, deuda técnica, latencia p95) sin descargar nada. El monitoreo de rendimiento se adelanta al merge, no se descubre en producción.
- **Detalle técnico:** métricas con `promphp/prometheus_client_php` sobre APCu en un único proceso; etiquetas por patrón de ruta para limitar la cardinalidad.

## Modelo de datos
- Specs 002: [`specs/002-usuarios-roles/data-model.md`](../specs/002-usuarios-roles/data-model.md)
- Spec 003: [`specs/003-portafolio-fases/data-model.md`](../specs/003-portafolio-fases/data-model.md)
- Specs 004-010: cada una añade su `data-model.md` en el plan.
