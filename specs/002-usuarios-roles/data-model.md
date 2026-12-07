# Modelo de datos: spec 002

## Colección `users`
| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `name` | string | |
| `email` | string | único, en minúsculas |
| `password` | string | hash bcrypt (cast `hashed`) |
| `role` | string | `superadmin` \| `gerente` |
| `active` | bool | por defecto `true` |
| `remember_token` | string? | |
| `created_at`, `updated_at` | date | |

**Índices:** `{email: 1}` único, `{role: 1}`.

## Colección `audit_logs` (solo se añaden registros)
| Campo | Tipo | Notas |
|---|---|---|
| `user_id` | string? | `null` para acciones anónimas (login fallido) |
| `user_name` | string? | se copia para que el registro sobreviva a cambios de nombre |
| `action` | string | `<entidad>.<verbo>`: `usuario.creado`, `sesion.inicio`, `fase.paso_aprobado`… |
| `entity_type` | string? | nombre corto de la clase: `User`, `Project`… |
| `entity_id` | string? | |
| `project_id` | string? | se rellena solo si la entidad es un proyecto, o se pasa explícitamente; permite el filtro por proyecto |
| `old_values`, `new_values` | documento embebido | sin `password` ni `remember_token` |
| `ip` | string? | |
| `created_at` | date | sin `updated_at` |

**Índices:** `{created_at: -1}`, `{user_id: 1}`, `{project_id: 1}`, `{action: 1}`.

**¿Embebido o referenciado?** Referenciado: la bitácora crece sin límite y se consulta de forma transversal; embebida en el usuario o el proyecto superaría el límite de 16 MB por documento.
