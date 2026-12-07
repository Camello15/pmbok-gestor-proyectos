# Especificación: Usuarios, roles, aislamiento y auditoría

**Rama:** `002-usuarios-roles` · **Responsable:** Camilo Velepucha · **Iteración:** 1 (MVP) · **Estado:** Implementada
**Entrada:** "Necesitamos gestionar el acceso al sistema con dos roles…" (plan.md §4, spec 002)

## Escenarios de usuario y pruebas

### Historia 1 · Iniciar sesión según el rol (P1)
Como usuario registrado quiero iniciar sesión con mi correo y contraseña para acceder a lo que me corresponde.
1. **Dado** un usuario activo, **cuando** introduce credenciales correctas, **entonces** entra a la página de inicio y el acceso queda en la auditoría.
2. **Dado** credenciales incorrectas, **cuando** intenta entrar, **entonces** ve un mensaje claro sin revelar cuál de los dos datos falló, y el intento fallido queda auditado.
3. **Dado** un usuario desactivado, **cuando** intenta entrar, **entonces** no puede; si ya tenía la sesión abierta, se le expulsa en su siguiente acción.
4. **Dado** 5 intentos fallidos seguidos, **cuando** lo intenta de nuevo, **entonces** debe esperar antes de reintentar.

### Historia 2 · Recuperar la contraseña (P2)
1. **Dado** un correo registrado, **cuando** pide recuperar la contraseña, **entonces** recibe un enlace válido durante 60 minutos.
2. **Dado** un correo no registrado, **cuando** lo pide, **entonces** ve el mismo mensaje (no se revela qué correos existen).
3. **Dado** un enlace válido, **cuando** define una contraseña nueva de 8 o más caracteres, **entonces** puede entrar con ella y el cambio queda auditado.

### Historia 3 · Administrar usuarios (P1, Superadmin)
1. **Dado** el Superadmin, **cuando** crea un usuario con nombre, correo, contraseña inicial y rol, **entonces** el usuario puede entrar y el alta queda auditada sin la contraseña.
2. **Dado** el Superadmin, **cuando** cambia el rol o desactiva a un usuario, **entonces** el cambio queda auditado con el valor anterior y el nuevo.
3. **Dado** un gerente, **cuando** intenta entrar en la administración, **entonces** recibe "acceso denegado".

### Historia 4 · Consultar la auditoría (P2, Superadmin)
1. **Dado** el Superadmin, **cuando** abre la bitácora, **entonces** ve quién, qué, cuándo, antes y después, del más reciente al más antiguo.
2. **Dado** filtros por usuario, tipo de acción, entidad y rango de fechas, **cuando** los aplica, **entonces** la lista se reduce a lo que coincide.

### Casos límite
- El último Superadmin activo no puede quitarse el rol ni desactivarse.
- Nadie puede desactivar su propia cuenta.
- El correo se trata sin distinguir mayúsculas.

## Requisitos funcionales
- **FR-001:** Dos roles: Superadmin (líder de la PMO) y Administrador (gerente de proyecto).
- **FR-002:** Inicio de sesión con correo y contraseña; cierre de sesión; recuperación por enlace temporal.
- **FR-003:** Solo el Superadmin crea usuarios, cambia roles y activa o desactiva cuentas.
- **FR-004:** Un gerente solo ve y gestiona sus proyectos asignados (la regla se aplica en la spec 003 y en todas las siguientes).
- **FR-005:** Bitácora de auditoría con usuario, acción, entidad, proyecto, valores anterior y nuevo, IP y fecha; inmutable desde la interfaz.
- **FR-006:** Se auditan los inicios de sesión (correctos y fallidos), los cierres, las altas, los cambios de rol, las activaciones, las desactivaciones y los restablecimientos de contraseña.
- **FR-007:** La bitácora nunca guarda contraseñas ni tokens.

## Entidades clave
- **Usuario:** nombre, correo único, contraseña cifrada, rol, activo.
- **Registro de auditoría:** actor, acción, entidad, proyecto (opcional), valores anterior y nuevo, IP y fecha.

## Criterios de éxito
- **SC-001:** El 100 % de los intentos de acceso a datos ajenos se rechaza (cubierto por tests).
- **SC-002:** Toda acción de FR-006 genera exactamente un registro de auditoría.
- **SC-003:** El Superadmin encuentra una acción concreta en menos de 30 segundos con los filtros.

## Aclaraciones
### Sesión 2026-12-06
- P: ¿Los gerentes pueden registrarse solos? → R: No; solo los crea el Superadmin.
- P: ¿Se borran usuarios? → R: No, se desactivan para conservar la trazabilidad.
- P: ¿Cómo se envía el correo de recuperación en el entorno académico? → R: Con el mailer `log` (queda en `storage/logs/laravel.log`); en producción se configura SMTP.
- P: ¿Nombre visible del rol "Administrador"? → R: "Administrador (gerente de proyecto)"; en el código es `gerente`.
