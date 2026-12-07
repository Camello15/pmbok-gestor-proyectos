# Tareas: spec 002 · Usuarios, roles, aislamiento y auditoría

## Fase 1 · Base
- [X] T001 Enum `App\Enums\Role` y modelo `User` con casts
- [X] T002 [P] Modelo `AuditLog` y `AuditService` (record + diff, oculta contraseñas)
- [X] T003 [P] `UserFactory` con los estados superadmin, gerente e inactive
- [X] T004 Migración de índices (`users`, `audit_logs`)

## Fase 2 · Historia 1 · Inicio de sesión (P1)
- [X] T005 [US1] Tests `AuthTest` (correcto, incorrecto, inactivo, expulsión, logout) — escritos antes
- [X] T006 [US1] `LoginController` con RateLimiter y limitador `login`
- [X] T007 [US1] Middleware `EnsureUserIsActive` y alias `role`
- [X] T008 [US1] Listeners de auditoría de Login/Logout/Failed en `AppServiceProvider`
- [X] T009 [US1] Vista `auth/login.blade.php` accesible

## Fase 3 · Historia 3 · Administrar usuarios (P1)
- [X] T010 [US3] Tests `UserAdministrationTest` y `UserAndProjectServiceTest` (último Superadmin, a sí mismo)
- [X] T011 [US3] `UserService`, `UserPolicy`, `StoreUserRequest`, `UpdateUserRequest`
- [X] T012 [US3] `Admin\UserController` y vistas index/create/edit

## Fase 4 · Historia 2 · Recuperar la contraseña (P2)
- [X] T013 [US2] Tests de recuperación (enlace, correo inexistente)
- [X] T014 [US2] `PasswordResetController`, broker con caché, vistas

## Fase 5 · Historia 4 · Auditoría (P2)
- [X] T015 [US4] Test de consulta y filtro
- [X] T016 [US4] `Admin\AuditLogController` y vista con filtros
