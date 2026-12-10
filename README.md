# Gestor de proyectos de software · PMBOK 7.ª edición

Aplicación web (Laravel 12 + MongoDB) para gestionar el portafolio de proyectos de software de una PMO, guiando a cada gerente por el ciclo de vida **Inicio → Planificación → Ejecución → Seguimiento y control → Cierre**, con cuadros de mando integrales (CMI). Proyecto académico, UTPL.

- Requisitos del producto: [`prompt.md`](prompt.md) · Roadmap SDD con Spec Kit: [`plan.md`](plan.md)
- Constitución: [`.specify/memory/constitution.md`](.specify/memory/constitution.md)
- Reparto y estado del trabajo: [`docs/REPARTO.md`](docs/REPARTO.md) · Cómo continuar una spec: [`docs/GUIA-CONTINUACION.md`](docs/GUIA-CONTINUACION.md)
- Arquitectura y ADRs: [`docs/arquitectura.md`](docs/arquitectura.md) · Lecciones aprendidas: [`docs/lecciones-aprendidas.md`](docs/lecciones-aprendidas.md)

## Inicio rápido (revisión del proyecto)
Solo hace falta [Docker](https://docs.docker.com/get-docker/) con Docker Compose. No hay que instalar PHP, Composer, Node ni MongoDB, ni crear un `.env`: el contenedor genera la clave de la aplicación y carga los datos de demostración al arrancar.

```bash
git clone https://github.com/Camello15/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos
docker compose up -d --build
```

La primera vez tarda unos minutos en construir la imagen. Después:

1. Abre http://localhost:8000 e inicia sesión como `pmo@demo.test` con la contraseña `password` para ver el portafolio completo.
2. Entra como `ana@demo.test`, `luis@demo.test` o `maria@demo.test` para ver la vista de un gerente (tabla de usuarios más abajo).
3. Grafana muestra el monitoreo en http://localhost:3000/d/gestor-pmbok (usuario `admin`, contraseña `admin`).

Para apagar todo: `docker compose down`. Para empezar de cero con los datos de demostración: `docker compose down -v && docker compose up -d`.

## Instalación con Docker (detalle)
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

### Usuarios y proyectos de prueba (contraseña `password`)
| Usuario | Rol |
|---|---|
| `pmo@demo.test` | Superadmin (líder de la PMO) |
| `ana@demo.test` | Gerente de PRY-001 y PRY-004 |
| `luis@demo.test` | Gerente de PRY-002 y PRY-005 |
| `maria@demo.test` | Gerente de PRY-003 |

El seeder (`database/seeders/DemoSeeder.php`) recorre cada proyecto con los servicios de la aplicación, así que cada fase superada deja sus datos y su rastro en la auditoría:

| Proyecto | Fase | Qué muestra | Salud en el CMI |
|---|---|---|---|
| PRY-001 Portal de matrículas | Inicio | Acta pendiente de aprobación del sponsor y 2 interesados | Verde |
| PRY-002 App móvil de biblioteca | Planificación | Enfoque, EDT, Gantt, presupuesto, equipo, RACI y riesgos; faltan comunicaciones, calidad y línea base | Amarillo (35 días en la fase) |
| PRY-003 ERP de inventarios | Ejecución | Kanban con tareas hechas, en curso y por hacer; horas, costos, incidentes y un entregable en revisión | Verde |
| PRY-004 Sistema de tutorías | Seguimiento y control | Línea base, informe EVM, solicitud de cambio rechazada, riesgos abiertos/en seguimiento y lección registrada; sobrecosto del 25 % | Rojo (fecha de fin vencida) |
| PRY-005 Migración a la nube | Cierre | Datos de Seguimiento, aceptación formal e informe final (SPI 1,0 y CPI 1,04); falta consolidar las lecciones y aprobar el cierre | Verde |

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
- [x] No se avanza de fase sin entregables obligatorios y aprobación registrada; cada fase solo acepta sus propios registros (`PhaseGuardTest`, `PhaseServiceTest`, `PhaseFlowTest` y los tests de cada fase en `tests/Feature/{Inicio,Planificacion,Ejecucion,Cierre}`)
- [x] Las solicitudes de cambio actualizan la línea base y se auditan (spec 008; tests `SeguimientoControl/ChangeRequestTest`)
- [x] KPIs de los CMI con tests de EVM (specs 005, 008 y 010; suites `Scorecard*` y `Cmi*`)
- [x] Comentario automático en cada PR (spec 001) y Quality Gate bloqueante: `main` exige PR y los checks "Build y análisis estático", "Tests y cobertura" y "SonarQube Quality Gate"; SonarCloud analiza cada PR con `SONAR_TOKEN` (Quality Gate aprobado en los PR #17 y #18)
- [ ] Revisión WCAG 2.2 AA (spec 012: axe no encontró violaciones en 16 vistas y la revisión manual de teclado y foco consta en `docs/auditoria-ux.md`; falta evaluar la pantalla de Cierre)
- [x] Seeders: 1 superadmin, 3 gerentes y 5 proyectos en fases y estados de salud distintos (`DemoSeederTest`)

Cada fase solo acepta sus propios registros mientras el proyecto está en ella (middleware `phase:`, `PhaseGuardTest`): por ejemplo, no se puede crear una EDT en un proyecto que sigue en Inicio. El equipo se puede registrar en Planificación y en Ejecución.
