# Plan de implementación: Usuarios, roles, aislamiento y auditoría

**Rama:** `002-usuarios-roles` · **Spec:** [spec.md](spec.md)

## Enfoque
- `App\Enums\Role` (`superadmin`, `gerente`) como cast del modelo `User` (extiende `MongoDB\Laravel\Auth\User`).
- Login propio (`Auth\LoginController`) con `Auth::attempt([... 'active' => true])` y `RateLimiter` (5 intentos fallidos por correo+IP; 10 POST por minuto e IP con el limitador nombrado `login`).
- Recuperación con `Password` broker y repositorio de tokens en caché (`config/auth.php`).
- `App\Services\AuditService::record()` como **punto único** de auditoría. Los eventos `Login`, `Logout`, `Failed` y `PasswordReset` se escuchan en `AppServiceProvider`.
- `App\Services\UserService` con las reglas "último Superadmin" y "no a sí mismo".
- Autorización: `UserPolicy` + middleware `role:superadmin` en el grupo `/admin`; `EnsureUserIsActive` en el grupo `web`.

## Comprobación de la constitución
| Principio | Cómo se cumple |
|---|---|
| II Mínimo privilegio | `role:superadmin` + `UserPolicy`; tests de 403 para el gerente |
| III Trazabilidad | `AuditService` en cada acción; FR-006 cubierto por tests |
| IV Test-first | `AuthTest`, `UserAdministrationTest`, `UserAndProjectServiceTest` |
| VII MVC | Controllers delgados, `StoreUserRequest` y `UpdateUserRequest`, lógica en `UserService` |

## Contrato para las demás specs
```php
// Registrar cualquier acción relevante (specs 003-012):
app(\App\Services\AuditService::class)->record(
    'acta.aprobada',          // acción: <entidad>.<verbo_en_participio>
    $project,                 // entidad afectada (opcional)
    ['estado' => 'borrador'], // valores anteriores
    ['estado' => 'aprobada'], // valores nuevos
);
// Para registrar solo los campos que cambian:
[$old, $new] = $audit->diff($antes, $despues);
```
Ver [data-model.md](data-model.md) para el esquema.
