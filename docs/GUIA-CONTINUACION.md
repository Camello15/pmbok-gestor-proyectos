# Guía para continuar una spec (Cristina y Bryan)

## 1. Preparar el equipo (una sola vez)
```bash
git clone https://github.com/Camello15/pmbok-gestor-proyectos.git
cd pmbok-gestor-proyectos
docker compose up -d --build          # app en http://localhost:8000 (pmo@demo.test / password)

# Spec Kit
uv tool install specify-cli --from git+https://github.com/github/spec-kit.git
cp .specify/memory/constitution.md /tmp/constitution.md   # copia de seguridad
specify init --here --integration claude                  # crea las skills .claude/skills/speckit-* y las plantillas
cp /tmp/constitution.md .specify/memory/constitution.md   # restaurar la constitución del equipo
```
> En Windows (PowerShell) usa `Copy-Item` en lugar de `cp` y `$env:TEMP` en lugar de `/tmp`.

Para correr los tests en tu máquina sin Docker para la app necesitas PHP 8.3+ con las extensiones `mongodb` y `pcov`, y Composer (ver `specs/001-base-y-ci/quickstart.md`). Si no quieres instalarlos, el pipeline del PR los ejecuta por ti.

## 2. Ciclo por spec
```bash
git checkout main && git pull
git checkout -b 004-fase-inicio
```
En Claude Code, dentro del repo:
1. Lee tu `specs/NNN-*/spec.md`. Ya está **especificada y aclarada**: si quieres añadir preguntas, ejecuta `/speckit.clarify`.
2. `/speckit.plan` + el prompt base de [`plan.md` §5](../plan.md) + el texto de la sección **"Notas para `/speckit.plan`"** de tu spec.
3. `/speckit.tasks` → revisa que los tests van antes de la implementación.
4. `/speckit.analyze` → corrige las inconsistencias críticas.
5. `/speckit.implement`.
6. `git push -u origin NNN-…` y abre el PR contra `main`. Espera el comentario automático y que todo esté en verde.

## 3. Reglas de integración (ya implementadas en 001-003)
| Necesitas… | Usa… |
|---|---|
| Autorizar | `$this->authorize('manage', $project)` (escritura) / `'view'` (lectura) |
| Listar proyectos | `Project::visibleTo($user)` |
| Auditar | `app(AuditService::class)->record('entidad.accion', $modelo, $antes, $despues)` |
| Completar un entregable de fase | `app(PhaseService::class)->completeDeliverable($project, 'clave', $user)` |
| Mostrar tu pantalla en la ficha | `resources/views/phases/{fase}.blade.php` |
| Formularios accesibles | `<x-field name="…" label="…" required />` |
| Estilos | `card`, `btn-primary`, `btn-secondary`, `btn-danger`, `form-input`, `table-base`, `badge` (en `resources/css/app.css`) |
| Confirmar acciones destructivas | `<form data-confirm="¿Seguro…?">` |
| Tests | Extiende `Tests\TestCase` (vacía MongoDB y carga la plantilla); helpers `$this->superadmin()` y `$this->gerente()` |

Contrato completo: [`specs/003-portafolio-fases/contracts/phase-service.md`](../specs/003-portafolio-fases/contracts/phase-service.md).

## 4. Definición de terminado (de `plan.md` §1)
- [ ] Criterios de aceptación cubiertos por tests (incluido el 403 de un gerente ajeno)
- [ ] Cobertura ≥ 80 % en tus Services y Policies
- [ ] Quality Gate en verde y comentario del pipeline en el PR
- [ ] `auto=true` en tus entregables de `PhaseTemplateSeeder`
- [ ] Datos de demo para tu fase en `DemoSeeder` (o que lo haga Bryan en la 012)
- [ ] `tasks.md` con las tareas marcadas y `docs/REPARTO.md` actualizado
