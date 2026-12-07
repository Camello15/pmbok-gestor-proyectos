# Plan de implementación: Base técnica y pipeline de calidad

**Rama:** `001-base-y-ci` · **Spec:** [spec.md](spec.md)

## Resumen
Esqueleto Laravel 12 sobre MongoDB, imagen Docker, Docker Compose para el entorno local y un workflow de GitHub Actions con cuatro etapas y un comentario automático en el PR.

## Contexto técnico
| Aspecto | Decisión |
|---|---|
| Lenguaje | PHP 8.4 (mínimo 8.3) |
| Framework | Laravel 12 (estructura simplificada de `bootstrap/app.php`) |
| Base de datos | MongoDB 7 con `mongodb/laravel-mongodb` 5.x |
| Front-end | Blade + Tailwind CSS 4 compilado con Vite |
| Tests | PHPUnit 11 + PCOV para cobertura |
| Calidad | Laravel Pint (preset laravel), Larastan nivel 4 (meta: 6), SonarQube/SonarCloud |
| CI | GitHub Actions (`.github/workflows/ci.yml`) |
| Contenedores | `Dockerfile` multi-etapa (assets → vendor → runtime) y `docker-compose.yml` |
| Sesión, caché y tokens de contraseña | En ficheros (sin tablas relacionales) |

## Comprobación de la constitución
| Principio | Cumple | Cómo |
|---|---|---|
| IV Test-first | ✅ | La suite corre en cada PR con cobertura |
| V Calidad continua | ✅ | Pipeline con Quality Gate bloqueante y comentario |
| VII MVC simple | ✅ | Sin capas extra; dependencias justificadas abajo |

**Dependencias añadidas y justificación:** `mongodb/laravel-mongodb` (exigida por prompt.md §6), `promphp/prometheus_client_php` (spec 011), `larastan/larastan` y `laravel/pint` (análisis estático exigido en §7.1). No se añadió Breeze ni Jetstream: el login es pequeño y así evitamos dependencias de base de datos relacional.

## Estructura
```text
app/                      Controllers, Requests, Policies, Services, Models, Enums, Middleware
bootstrap/app.php         Rutas, middleware global (métricas) y alias "role"
config/                   Solo las claves que difieren de Laravel (database, auth, metrics…)
database/                 Factories, seeders e índices de MongoDB (migración)
resources/views           Blade (layout accesible + componentes x-field y x-phase-stepper)
tests/Unit, tests/Feature
.github/workflows/ci.yml  Pipeline de PR      .github/scripts/   Resumen de tests, Prometheus, comentario
Dockerfile, docker/, docker-compose.yml, docker-compose.ci.yml
sonar-project.properties, phpstan.neon, pint.json
```

## Diseño del pipeline
```mermaid
flowchart LR
  PR[Pull Request] --> SA[Build + Pint + Larastan]
  PR --> T[PHPUnit + cobertura<br/>MongoDB de servicio]
  T --> S[SonarQube<br/>qualitygate.wait=true]
  SA --> O[Entorno efímero + k6<br/>Prometheus + Grafana]
  SA & T & S & O --> C[Comentario fijo en el PR]
```
- El job de SonarQube falla si el Quality Gate no es `OK`, y ese job se marca como obligatorio en la protección de la rama → merge bloqueado.
- El comentario se publica con `marocchino/sticky-pull-request-comment` y la cabecera `pipeline-calidad`, por eso se actualiza en lugar de duplicarse.

## Seguimiento de complejidad
| Desviación | Por qué | Alternativa descartada |
|---|---|---|
| Servidor embebido de PHP (`artisan serve`) en el contenedor | Un único proceso comparte APCu para las métricas sin añadir Redis | php-fpm + nginx: más piezas para un proyecto académico |
