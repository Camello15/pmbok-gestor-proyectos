# Gestor de proyectos de software · PMBOK 7.ª edición

Aplicación web (Laravel 12 + MongoDB) para gestionar el portafolio de proyectos de software de una PMO, guiando a cada gerente por el ciclo de vida **Inicio → Planificación → Ejecución → Seguimiento y control → Cierre**, con cuadros de mando integrales (CMI). Proyecto académico, UTPL.

- Requisitos del producto: [`prompt.md`](prompt.md) · Roadmap SDD con Spec Kit: [`plan.md`](plan.md)
- Constitución: [`.specify/memory/constitution.md`](.specify/memory/constitution.md)
- Reparto y estado del trabajo: [`docs/REPARTO.md`](docs/REPARTO.md) · Cómo continuar una spec: [`docs/GUIA-CONTINUACION.md`](docs/GUIA-CONTINUACION.md)
- Arquitectura y ADRs: [`docs/arquitectura.md`](docs/arquitectura.md) · Lecciones aprendidas: [`docs/lecciones-aprendidas.md`](docs/lecciones-aprendidas.md)

## Instalación con Docker (recomendado)
```bash
docker compose up -d --build
```
| Servicio | URL |
|---|---|
| Aplicación | http://localhost:8000 |
| Estado | http://localhost:8000/estado |
| Métricas Prometheus | http://localhost:8000/metrics |
| Prometheus | http://localhost:9090 |
| Grafana | http://localhost:3000/d/gestor-pmbok (admin / admin) |
| SonarQube (opcional) | `docker compose --profile sonar up -d` → http://localhost:9000 |

### Usuarios de prueba (contraseña `password`)
| Usuario | Rol |
|---|---|
| `pmo@demo.test` | Superadmin (líder de la PMO) |
| `ana@demo.test` | Gerente de PRY-001 (Inicio) y PRY-004 (Seguimiento y control) |
| `luis@demo.test` | Gerente de PRY-002 (Planificación) y PRY-005 (Cierre) |
| `maria@demo.test` | Gerente de PRY-003 (Ejecución) |

## Desarrollo sin Docker para la app
Requisitos: PHP 8.3+ con `mongodb` (y `pcov` para cobertura), Composer, Node 20+ y MongoDB.
```bash
cp .env.example .env            # cambia DB_URI a mongodb://127.0.0.1:27017
composer install && npm install && npm run build
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
Calidad: `vendor/bin/phpunit` · `vendor/bin/pint --test` · `vendor/bin/phpstan analyse`

## Variables de entorno
| Variable | Por defecto | Uso |
|---|---|---|
| `DB_URI`, `DB_DATABASE` | `mongodb://127.0.0.1:27017`, `pmbok` | Conexión a MongoDB |
| `APP_KEY` | — | Se genera sola en Docker; defínela en producción |
| `MAIL_MAILER` | `log` | Correos de recuperación de contraseña en `storage/logs` |
| `METRICS_STORAGE` | `apcu` | `memory` en los tests |
| `METRICS_TOKEN` | vacío | Protege `/metrics` con `Authorization: Bearer` |
| `LOGIN_RATE_LIMIT` | `10` | Intentos de login por minuto e IP |
| `SEED_DEMO` | `false` (`true` en compose) | Carga los datos de demostración al arrancar |

## Pipeline de CI/CD
Cada PR ejecuta `.github/workflows/ci.yml`: Pint + Larastan → PHPUnit con cobertura → SonarQube (Quality Gate bloqueante) → entorno efímero + k6 + Prometheus + captura de Grafana → **comentario automático en el PR**. El merge en `main` publica la imagen en GHCR (`cd.yml`). Configuración de SonarCloud y de la protección de rama: [`specs/001-base-y-ci/quickstart.md`](specs/001-base-y-ci/quickstart.md).

## Estado de los criterios de aceptación (prompt.md §8)
- [x] Un gerente no puede ver ni modificar proyectos ajenos (tests `ProjectPortfolioTest`, `ProjectPolicyTest`)
- [x] No se avanza de fase sin entregables obligatorios y aprobación registrada (`PhaseServiceTest`, `PhaseFlowTest`)
- [ ] Las solicitudes de cambio actualizan la línea base y se auditan (spec 008)
- [ ] KPIs de los CMI con tests de EVM (specs 005, 008 y 010)
- [x] Comentario automático en cada PR y Quality Gate bloqueante (spec 001; falta configurar `SONAR_TOKEN`)
- [ ] Revisión WCAG 2.2 AA (spec 012; la base ya es accesible)
- [x] Seeders: 1 superadmin, 3 gerentes y 5 proyectos en fases distintas (los estados de salud llegan con la 005 y la 012)
