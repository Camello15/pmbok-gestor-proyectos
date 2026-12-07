# Modelo de datos: spec 003

## Colección `projects`
```json
{
  "_id": "ObjectId",
  "code": "PRY-001",
  "name": "Portal de matrículas",
  "description": "…",
  "manager_id": "<id de users, como string>",
  "status": "activo | suspendido | cerrado",
  "current_phase": "inicio | planificacion | ejecucion | seguimiento_control | cierre",
  "start_date": "2026-08-01",
  "end_date": "2027-06-01",
  "budget": 45000.0,
  "deliverables": [
    {
      "key": "acta_constitucion", "phase": "inicio", "name": "Acta de constitución",
      "domain": "enfoque_ciclo_vida", "required": true, "auto": false,
      "completed": true, "completed_at": "2026-12-06T10:00:00-05:00",
      "completed_by": "<user id>", "completed_by_name": "Ana Torres", "evidence": "https://…"
    }
  ],
  "transitions": [
    {
      "id": "a1b2c3d4e5f60718", "from": "inicio", "to": "planificacion", "status": "aprobada",
      "requested_by": "<id>", "requested_by_name": "Ana Torres", "requested_at": "…", "request_comment": "…",
      "decided_by": "<id>", "decided_by_name": "PMO Superadmin", "decided_at": "…", "decision_comment": "…"
    }
  ],
  "phase_history": {
    "inicio": { "started_at": "…", "completed_at": "…" },
    "planificacion": { "started_at": "…", "completed_at": null }
  },
  "created_at": "date", "updated_at": "date"
}
```
**Índices:** `{code: 1}` único, `{manager_id: 1}` (aislamiento por gerente), `{current_phase: 1, status: 1}` (filtros y métricas).

### Qué se embebe y qué se referencia
| Dato | Decisión | Motivo |
|---|---|---|
| Entregables, transiciones, historial de fases | **Embebidos** | Pequeños y acotados; siempre se leen con el proyecto; el cambio de fase es una sola escritura atómica |
| Gerente | **Referenciado** (`manager_id`) | El usuario existe por sí mismo y se reasigna |
| Artefactos de cada fase (acta, interesados, riesgos, tareas, horas…) | **Colecciones propias con `project_id`** (specs 004-009) | Pueden crecer mucho (horas, tareas) y tienen su propio ciclo de vida y auditoría |
| Auditoría | **Colección propia** (spec 002) | Crece sin límite |

Fechas dentro de subdocumentos: cadenas ISO 8601 (evita conversiones de BSON UTCDateTime en arrays).

## Colección `phase_templates`
| Campo | Tipo |
|---|---|
| `phase` | string (enum Phase) |
| `key` | string único: contrato con las specs de fase |
| `name` | string |
| `domain` | string (enum PerformanceDomain) |
| `required` | bool |
| `auto` | bool: lo completa una pantalla de fase |
| `order` | int (`orden_de_fase * 100 + n`) |

**Índices:** `{key: 1}` único, `{order: 1}`.
