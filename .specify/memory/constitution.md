# Constitución del proyecto: Gestor de proyectos de software PMBOK

**Versión:** 1.0.0 · **Ratificada:** 2026-12-06 · **Última modificación:** 2026-12-06

Estos principios son **no negociables**. Toda especificación (`spec.md`), plan (`plan.md`) y lista de tareas (`tasks.md`) debe cumplirlos. `/speckit.analyze` marca como crítica cualquier contradicción con esta constitución.

## Principios

### I. Marco PMBOK 7.ª edición
El ciclo de vida del proyecto es **Inicio → Planificación → Ejecución → Seguimiento y control → Cierre**. Cada entregable se asocia a uno o más de los 8 dominios de desempeño (Interesados, Equipo, Enfoque de desarrollo y ciclo de vida, Planificación, Trabajo del proyecto, Entrega, Medición, Incertidumbre). No se avanza de fase sin los entregables obligatorios y una aprobación registrada.

### II. Aislamiento por proyecto y mínimo privilegio
El **Superadmin** (líder de la PMO) ve todo el portafolio; el **Administrador** (gerente de proyecto) solo ve y gestiona los proyectos que tiene asignados. Toda acción se autoriza por proyecto mediante una Policy y se prueba con tests (caso permitido y caso denegado).

### III. Trazabilidad
Toda acción relevante queda en la bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo) mediante `App\Services\AuditService`. Las líneas base solo cambian mediante solicitudes de cambio aprobadas.

### IV. Test-first
Los tests se escriben antes de la implementación. Cobertura ≥ 80 % en la lógica de negocio (`app/Services`) y en las Policies (`app/Policies`). Los cálculos de EVM y KPIs se prueban con casos numéricos conocidos.

### V. Calidad continua
Cada Pull Request ejecuta el pipeline de CI (Pint, Larastan, tests con cobertura, SonarQube con Quality Gate bloqueante, monitoreo con Prometheus y Grafana) y publica un comentario automático con los resultados.

### VI. Usabilidad y accesibilidad
Heurísticas de Nielsen, WCAG 2.2 AA, interfaz en español, responsive y navegación guiada por fases.

### VII. Arquitectura MVC simple en Laravel
Controllers delgados, Policies para la autorización, Form Requests para la validación y Services para la lógica de negocio. MongoDB como base de datos (`mongodb/laravel-mongodb`). No se añaden dependencias ni capas sin justificarlas en el `plan.md` de la spec.

### VIII. Specs pequeñas e incrementales
Cada spec produce valor utilizable y demostrable con datos semilla.

## Restricciones técnicas compartidas

- Los entregables de cada fase se marcan como completos **solo** a través de `App\Services\PhaseService::completeDeliverable()` (ver `specs/003-portafolio-fases/contracts/phase-service.md`).
- Las claves de entregables (`acta_constitucion`, `registro_interesados`, …) son las del catálogo de `database/seeders/PhaseTemplateSeeder.php`; añadir una clave nueva requiere actualizar ese seeder.
- Los nombres de rol en código son `superadmin` y `gerente`; en la interfaz se muestran como "Superadmin" y "Administrador (gerente de proyecto)".

## Gobierno

- La constitución prevalece sobre cualquier otra práctica del repositorio.
- Una enmienda requiere un PR que modifique este archivo, explique el motivo y lo aprueben los tres integrantes. Se versiona con SemVer (MAJOR: se elimina o redefine un principio; MINOR: se añade un principio; PATCH: redacción).
