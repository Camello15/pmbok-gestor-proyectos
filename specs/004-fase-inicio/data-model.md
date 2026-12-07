# Modelo de datos: Fase de Inicio (Spec 004)

## 1. Colección `project_charters` (1 documento por proyecto)
Referencia a `projects._id` mediante `project_id` (no se embebe en `projects` para mantener liviano el listado del portafolio y aislar el historial de aprobación).

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | ObjectId | Sí | Identificador único del acta |
| `project_id` | string | Sí | Referencia a `Project::$id` (**índice único**) |
| `objective` | string | Sí | Objetivo general del proyecto |
| `business_justification` | string | Sí | Justificación de negocio |
| `high_level_scope` | string | Sí | Alcance de alto nivel |
| `preliminary_budget` | double | Sí | Presupuesto preliminar (`>= 0`); al aprobarse actualiza `Project::$budget` |
| `preliminary_start_date` | string (ISO date) | Sí | Fecha de inicio prevista (`YYYY-MM-DD`) |
| `preliminary_end_date` | string (ISO date) | Sí | Fecha de fin prevista (`>= preliminary_start_date`) |
| `sponsor_name` | string | Sí | Nombre del patrocinador (interesado externo) |
| `assumptions` | string | No | Supuestos iniciales |
| `constraints` | string | No | Restricciones iniciales |
| `success_criteria` | string | Sí | Criterios de éxito de alto nivel |
| `status` | string | Sí | `borrador` \| `pendiente_aprobacion` \| `aprobada` |
| `approval` | object / null | No | `{ approved_by_name, approved_at, comment, evidence }` cuando `status === 'aprobada'` |
| `rejection_reason` | string / null | No | Último motivo de rechazo cuando vuelve a `borrador` |
| `approval_history` | array<object> | Sí | Bitácora interna de envíos, aprobaciones y rechazos |
| `created_at` / `updated_at` | UTCDateTime | Sí | Marcas temporales |

## 2. Colección `stakeholders` (N documentos por proyecto)
Referencia a `projects._id` mediante `project_id` (**índice simple**).

| Campo | Tipo BSON | Obligatorio | Descripción |
|---|---|---|---|
| `_id` | ObjectId | Sí | Identificador único del interesado |
| `project_id` | string | Sí | Referencia a `Project::$id` (**índice**) |
| `name` | string | Sí | Nombre completo del interesado o grupo |
| `role_or_organization` | string | Sí | Rol en el proyecto u organización |
| `contact` | string | No | Correo, teléfono o canal de contacto |
| `power` | int (1..5) | Sí | Nivel de poder (`>= 3` = Alto) |
| `interest` | int (1..5) | Sí | Nivel de interés (`>= 3` = Alto) |
| `quadrant` | string | Sí | Calculado: `gestionar_de_cerca` \| `mantener_satisfecho` \| `mantener_informado` \| `monitorear` |
| `engagement_strategy` | string | Sí | Estrategia de involucramiento |
| `created_at` / `updated_at` | UTCDateTime | Sí | Marcas temporales |
