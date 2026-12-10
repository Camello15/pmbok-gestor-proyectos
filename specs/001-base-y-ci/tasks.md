# Tareas: spec 001 · Base técnica y pipeline de calidad

Formato: `[ID] [P?] [Historia] Descripción` · `[P]` = paralelizable · `[X]` = hecha

## Fase 1 · Preparación
- [X] T001 Crear `composer.json` (Laravel 12, laravel-mongodb, Pint, Larastan, PHPUnit)
- [X] T002 [P] Crear el esqueleto: `artisan`, `bootstrap/app.php`, `bootstrap/providers.php`, `public/index.php`, carpetas de `storage/`
- [X] T003 [P] Configuración mínima en `config/` (app, database, auth, cache, session, queue, mail)
- [X] T004 [P] `.env.example`, `.gitignore`, `.dockerignore`

## Fase 2 · Base común
- [X] T005 `phpunit.xml` con base de datos `pmbok_test` y `tests/TestCase.php` que la vacía antes de cada test
- [X] T006 [P] `pint.json` y `phpstan.neon`
- [X] T007 [P] Tailwind + Vite (`package.json`, `vite.config.js`, `resources/css/app.css`) y layout accesible `layouts/app.blade.php`

## Fase 3 · Historia 2 · Entorno local (P2, va primero porque la necesita la CI)
- [X] T008 [US2] Test `tests/Feature/StatusAndMetricsTest::test_la_pagina_de_estado…` (escrito antes)
- [X] T009 [US2] `StatusController` y vista `status.blade.php`
- [X] T010 [US2] `Dockerfile` multi-etapa, `docker/php.ini`, `docker/entrypoint.sh`
- [X] T011 [US2] `docker-compose.yml` (app, mongo, prometheus, grafana, sonarqube con perfil)

## Fase 4 · Historia 1 · Retroalimentación en el PR (P1)
- [X] T012 [US1] `.github/workflows/ci.yml`: job de análisis estático
- [X] T013 [US1] Job de tests con MongoDB de servicio, PCOV, JUnit y Clover
- [X] T014 [US1] `sonar-project.properties` y job de SonarQube con Quality Gate bloqueante
- [X] T015 [P] [US1] `.github/scripts/summarize_tests.py`
- [X] T016 [P] [US1] `.github/scripts/pr_comment.py` y job `pr-comment` con comentario fijo
- [X] T017 [US1] **Manual, dueño del repo:** crear `SONAR_TOKEN` y la protección de rama (ver quickstart.md). **Evidencia (2026-12-10):** `SONAR_TOKEN` creado; Automatic Analysis desactivado en SonarCloud; `main` exige los checks "Build y análisis estático", "Tests y cobertura" y "SonarQube Quality Gate"; Quality Gate aprobado en los PR #17 y #18.

## Fase 5 · Pulido
- [X] T018 README con instalación, variables de entorno y usuarios demo
- [X] T019 Actualizar `CLAUDE.md`
