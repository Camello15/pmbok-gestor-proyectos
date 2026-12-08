# Modelo de datos: Fase de Ejecución (Spec 007)

- **`tasks`**: `project_id`, `activity_id` (nullable, ID de actividad en línea base), `title`, `description` (nullable), `status` (`por_hacer`, `en_curso`, `en_revision`, `hecho`), `responsible` (nullable), `percent_complete` (`0..100`), `actual_start_date` (`Y-m-d`, nullable), `actual_end_date` (`Y-m-d`, nullable).
- **`task_progress_log`**: `project_id`, `task_id`, `date` (`Y-m-d`), `percent_complete` (`0..100`), `recorded_by`.
- **`time_entries`**: `project_id`, `task_id`, `team_member_id`, `date` (`Y-m-d`), `hours` (float), `hourly_rate` (float snapshot), `cost` (float = `hours * hourly_rate`), `description`.
- **`direct_costs`**: `project_id`, `task_id` (nullable), `concept`, `category`, `date` (`Y-m-d`), `amount` (float).
- **`incidents`**: `project_id`, `title`, `description`, `priority` (`baja`, `media`, `alta`, `critica`), `owner`, `status` (`abierto`, `en_progreso`, `resuelto`, `cerrado`), `resolution` (nullable), `reported_by_client` (bool).
- **`client_deliverables`**: `project_id`, `scope_ref_type` (`wbs`|`backlog`|null), `scope_ref_id` (nullable), `name`, `description` (nullable), `status` (`en_trabajo`, `en_revision_cliente`, `aceptado`), `presented_at` (nullable), `reviewed_by` (nullable), `reviewed_at` (nullable), `review_comment` (nullable), `last_rejection_reason` (nullable).