# Modelo de datos: Fase de Cierre (Spec 009)

1. **`project_closures` (`App\Models\ProjectClosure`)**:
   - `project_id`, `formal_acceptance_confirmed_at`, `formal_acceptance_confirmed_by`, `formal_acceptance_note`
   - `final_report` (subdocumento con `generated_at`, `generated_by`, `baseline_version`, `scope`, `schedule`, `cost`, `quality`, `conclusion`)
   - `closure_status` (`ninguna` | `pendiente` | `aprobada` | `rechazada`), `requested_by`, `requested_by_name`, `requested_at`, `request_comment`, `decided_by`, `decided_by_name`, `decided_at`, `decision_comment`, `closed_at`
2. **`consolidated_lessons` (`App\Models\ConsolidatedLesson`)**:
   - `project_id`, `project_code`, `project_name`, `source_lesson_id`, `what_went_well`, `what_to_improve`, `recommendation`, `domain`, `consolidated_by`