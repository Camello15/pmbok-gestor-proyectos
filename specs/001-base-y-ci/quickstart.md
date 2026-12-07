# Quickstart: spec 001

## Levantar el entorno local
```bash
git clone https://github.com/Camello15/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos
docker compose up -d --build
```
| Servicio | URL | Acceso |
|---|---|---|
| Aplicación | http://localhost:8000 | `pmo@demo.test` / `password` (Superadmin) · `ana@demo.test`, `luis@demo.test`, `maria@demo.test` / `password` (gerentes) |
| Estado | http://localhost:8000/estado | público |
| Métricas | http://localhost:8000/metrics | público (token opcional) |
| Prometheus | http://localhost:9090 | — |
| Grafana | http://localhost:3000/d/gestor-pmbok | admin / admin |
| SonarQube (opcional) | http://localhost:9000 | `docker compose --profile sonar up -d` · admin / admin |

## Ejecutar los tests sin Docker para la app
Requisitos: PHP 8.3+ con las extensiones `mongodb` y `pcov`, Composer y un MongoDB accesible.
```bash
docker compose up -d mongo
composer install
DB_URI=mongodb://127.0.0.1:27017 vendor/bin/phpunit
vendor/bin/pint --test && vendor/bin/phpstan analyse
```

## Configurar SonarCloud (una sola vez, dueño del repo)
1. Entrar en https://sonarcloud.io con GitHub e importar `Camello15/pmbok-gestor-proyectos`. Desactivar "Automatic Analysis" (el análisis lo hace el pipeline).
2. Ajustar `sonar.organization` y `sonar.projectKey` en `sonar-project.properties` si SonarCloud asigna otros.
3. En *My Account → Security*, generar un token.
4. En GitHub: *Settings → Secrets and variables → Actions → New repository secret* → `SONAR_TOKEN`. (Solo si se usa un SonarQube propio: `SONAR_HOST_URL`.)
5. En SonarCloud, dejar el Quality Gate "Sonar way" o crear uno con: cobertura en código nuevo ≥ 80 %, duplicación ≤ 3 %, 0 bugs y 0 vulnerabilidades nuevas.

## Bloquear el merge (protección de rama)
*Settings → Branches → Add rule* para `main`:
- ✅ Require a pull request before merging
- ✅ Require status checks to pass → marcar **Tests y cobertura**, **SonarQube Quality Gate** y **Build y análisis estático**.
