# Rutas HTTP: specs 001, 002, 003 y 011

| Método | URI | Nombre | Acceso |
|---|---|---|---|
| GET | `/estado` | `status` | público (HTML o JSON) |
| GET | `/metrics` | `metrics` | público; `Authorization: Bearer` si hay `METRICS_TOKEN` |
| GET/POST | `/login` | `login` | invitado |
| POST | `/logout` | `logout` | autenticado |
| GET/POST | `/recuperar-contrasena` | `password.request` / `password.email` | invitado |
| GET | `/restablecer-contrasena/{token}` | `password.reset` | invitado |
| POST | `/restablecer-contrasena` | `password.update` | invitado |
| GET | `/` | `dashboard` | autenticado (la spec 005 la convierte en CMI) |
| GET | `/proyectos` | `projects.index` | autenticado; filtrado por `visibleTo` |
| GET/POST | `/proyectos/crear`, `/proyectos` | `projects.create` / `projects.store` | Superadmin |
| GET | `/proyectos/{project}` | `projects.show` | `view` |
| GET/PUT | `/proyectos/{project}/editar`, `/proyectos/{project}` | `projects.edit` / `projects.update` | `update` (Superadmin) |
| PATCH | `/proyectos/{project}/entregables/{key}` | `projects.deliverables.update` | `manage` (gerente) |
| POST | `/proyectos/{project}/paso-de-fase` | `projects.transitions.store` | `requestAdvance` (gerente) |
| POST | `/proyectos/{project}/paso-de-fase/decision` | `projects.transitions.decide` | `decideAdvance` (Superadmin) |
| GET/POST/PUT | `/admin/usuarios…` | `admin.users.*` | Superadmin |
| GET | `/admin/auditoria` | `admin.audit.index` | Superadmin |
| GET/POST/PATCH/DELETE | `/admin/plantillas-de-fase…` | `admin.phase-templates.*` | Superadmin |

**Convención para las specs 004-009:** anidar bajo el proyecto, p. ej. `/proyectos/{project}/acta`, `/proyectos/{project}/riesgos`, con nombres `projects.charter.*`, `projects.risks.*`.
