# Modelo de datos: Fase de Planificación y líneas base (Spec 006)

Todas las colecciones incluyen project_id (string indexado) y marcas created_at / updated_at.

## 1. Enfoque, Alcance y Tiempo (PR 1)
- project_plans (1 por proyecto): project_id (único), approach (predictivo | agil | hibrido), justification (string).
- wbs_items: project_id, code (string: 1, 1.1, 1.1.1), parent_code (?string), name (string), description (?string), deliverable_description (string).
- backlog_items: project_id, code (string: HU-01), title (string), description (?string), priority (alta | media | baja), story_points (int >= 1), order (int).
- activities: project_id, scope_ref_type (wbs | backlog), scope_ref_id (string), name (string), responsible (string), start_date (YYYY-MM-DD), end_date (YYYY-MM-DD), is_milestone (bool), predecessor_ids (array<string>, relaciones Fin-Inicio).

## 2. Presupuesto y Líneas Base (PR 2 — Contrato con Spec 008)
- budget_items: project_id, category (personal | software | hardware | servicios | contingencia), description (string), activity_id (?string), wbs_item_id (?string), month (YYYY-MM), amount (float >= 0).
- baselines (versionada e inmutable): project_id, version (int), approved_at (ISO8601), approved_by (string), reason (string), bac (float), wbs_snapshot (array), backlog_snapshot (array), activities (array de {id, name, start, end, planned_cost, milestone}), planned_value_by_month (mapa YYYY-MM => float).

## 3. Equipo, Riesgos, Comunicaciones y Calidad (PR 3 — Contrato con Spec 007)
- team_members: project_id, name (string), role (string), hourly_rate (float >= 0).
- raci_assignments: project_id, item_label (string), assignments (mapa team_member_id => R|A|C|I, validando exactamente una A por fila).
- risks: project_id, description (string), category (tecnico | alcance | cronograma | costo | recursos | externo), probability (1..5), impact (1..5), severity (1..25 = probability * impact), severity_level (baja | media | alta), response_strategy (evitar | mitigar | transferir | aceptar | explotar), response_plan (string), owner (string), trigger (string).
- communication_items: project_id, stakeholder_id (string ref stakeholders._id), information (string), frequency (string), channel (string), responsible (string).
- quality_criteria: project_id, deliverable_name (string), quality_standard (string), acceptance_criteria (string), verification_method (string).