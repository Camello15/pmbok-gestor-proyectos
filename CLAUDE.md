# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL): aplicación Laravel 12 + MongoDB para gestionar proyectos de software según el PMBOK 7. Se construye con **Spec-Driven Development (GitHub Spec Kit)**: roadmap en `plan.md`, constitución en `.specify/memory/constitution.md`, una carpeta por spec en `specs/NNN-nombre/`.

- Implementadas: 001, 002, 003 y 011 (Camilo Velepucha); 004, 006, 007 y 009 (Cristina Feijo); 005 (Bryan Villa).
- Pendientes, con `spec.md` ya aclarado: 008, 010 y 012 (Bryan Villa). Estado al día en `docs/REPARTO.md`.
- `database/seeders/DemoSeeder.php` crea los datos de demostración con los servicios de cada fase; si cambia un servicio de fase, revisa el seeder y `DemoSeederTest`.

## Comandos
```bash
docker compose up -d --build        # app :8000, mongo, prometheus :9090, grafana :3000
vendor/bin/phpunit                   # necesita MongoDB (DB_URI) y la extensión mongodb
vendor/bin/phpunit --filter PhaseServiceTest
vendor/bin/pint --test
vendor/bin/phpstan analyse
```
Los tests usan la base de datos `pmbok_test`; `Tests\TestCase` la vacía y carga `PhaseTemplateSeeder` antes de cada test.

## Arquitectura (resumen; detalle en `docs/arquitectura.md`)
- MVC simple: Controller delgado → Form Request → Policy → Service. Sin repositorios.
- `App\Services\AuditService::record()` para toda acción relevante.
- `App\Services\PhaseService` es el motor de fases; las specs de fase completan entregables con `completeDeliverable($project, 'clave', $user)`. Contrato: `specs/003-portafolio-fases/contracts/phase-service.md`.
- Aislamiento: `ProjectPolicy` (`view`, `manage`, `requestAdvance`, `decideAdvance`) y `Project::visibleTo($user)`.
- En `projects` se embeben los entregables, las transiciones y el historial de fases (fechas como cadenas ISO). Los artefactos de cada fase van en colecciones propias con `project_id`.
- Las rutas de escritura de cada fase llevan el middleware `phase:<fase>` (`EnsureProjectPhase`): solo se aceptan mientras el proyecto está en esa fase. Una ruta nueva de fase debe ir dentro de su grupo en `routes/web.php`.
- Cada fase añade su vista en `resources/views/phases/{fase}.blade.php` (incluida desde `projects/show`).
- Métricas: middleware global `RecordPrometheusMetrics` → `/metrics`.

## Convenciones
- Interfaz y mensajes en español; roles en código `superadmin` y `gerente`.
- Acciones de auditoría: `<entidad>.<verbo>` (`proyecto.creado`, `fase.paso_aprobado`).
- Cada ruta nueva de un proyecto necesita un test del 403 para un gerente ajeno.

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos, métodos y artefactos, y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` y se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. No edites a mano las carpetas de skills: reinstala o actualiza con el CLI.

```bash
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y
```

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |
