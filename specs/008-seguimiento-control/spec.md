# Especificación: Seguimiento, control y cambios

**Rama:** `008-seguimiento-control` · **Responsable:** Bryan Villa · **Iteración:** 3 · **Depende de:** 007 (datos), 006 (líneas base)
**Estado:** Cerrada; T001–T014 completas y criterios de aceptación verificados. Evidencia final en `tasks.md`, `plan.md` y `research.md`.
**Dominios PMBOK 7:** Medición · Incertidumbre
**Entrada:** "Durante el seguimiento y control el gerente necesita medir el desempeño del proyecto frente a sus líneas base con la técnica de valor ganado…" (plan.md §4, spec 008)

## Escenarios de usuario y pruebas

### Historia 1 · Valor ganado a una fecha de corte (P1)
1. **Dado** un proyecto con línea base y datos de ejecución, **cuando** el gerente elige una fecha de corte, **entonces** ve PV, EV, AC, CV, SV, CPI, SPI, EAC, ETC y VAC con su semáforo.
2. **Dado** el informe, **cuando** el gerente lo guarda, **entonces** queda una instantánea con la fecha de corte (para tendencias) y se completa `informe_valor_ganado`.

**Fórmulas (PMBOK 7, sección Medición):**
| Indicador | Fórmula |
|---|---|
| CV | EV − AC |
| SV | EV − PV |
| CPI | EV / AC |
| SPI | EV / PV |
| EAC | BAC / CPI (desempeño de costo típico) |
| ETC | EAC − AC |
| VAC | BAC − EAC |
| TCPI | (BAC − EV) / (BAC − AC) — opcional |

**Caso numérico de referencia para los tests:** BAC = 100 000; PV = 50 000; EV = 40 000; AC = 45 000 → CV = −5 000; SV = −10 000; CPI = 0,889; SPI = 0,8; EAC = 112 500; ETC = 67 500; VAC = −12 500.

**Semáforo por defecto:** CPI y SPI ≥ 0,95 verde; 0,85–0,95 amarillo; < 0,85 rojo (configurables en la 010).

### Historia 2 · Solicitudes de cambio (P1)
1. **Dado** un proyecto con líneas base, **cuando** el gerente crea una solicitud de cambio con descripción, justificación, tipo (alcance, cronograma o costo) e impacto estimado (días, costo y entregables afectados), **entonces** queda "pendiente".
2. **Dado** una solicitud pendiente, **cuando** el Superadmin (comité de control de cambios) la aprueba con un comentario, **entonces** se crea la **línea base versión N+1** con los cambios aplicados, se conserva la anterior y todo queda auditado.
3. **Dado** una solicitud, **cuando** se rechaza con un motivo, **entonces** la línea base no cambia.
4. Con al menos una solicitud resuelta se completa `control_cambios`.

#### Contrato para cambios de alcance

Una solicitud de tipo `alcance` debe declarar `scope_change.operation` (`add`, `remove` o `replace`) y `scope_change.kind` (`wbs` o `backlog`). `remove` y `replace` requieren `target_ref` con tipo e ID del elemento de la baseline vigente (por ejemplo `wbs:<id>`); `add` y `replace` requieren `new_item` con los campos requeridos por el tipo. Toda solicitud conserva además descripción, justificación, entregables afectados y referencia de auditoría.

- WBS: código jerárquico, nombre y descripción del entregable; código único en la baseline.
- Backlog: código, título, prioridad y puntos de historia; código único en la baseline.
- Retiro o sustitución requiere un objetivo único existente en la baseline vigente. WBS con hijos, actividades vinculadas o partidas presupuestarias asociadas no se pueden retirar ni sustituir. Una operación inválida no cambia el estado de la solicitud ni crea una baseline.
- La aprobación aplica la operación a una copia del snapshot y crea N+1 con referencia a la solicitud y detalle del impacto; N permanece intacta. Solo una aplicación por solicitud es válida.

La aplicación es append-only y usa una reclamación atómica por solicitud y un bloqueo por proyecto. El despliegue MongoDB disponible no soporta transacciones multidocumento; una interrupción deja la solicitud recuperable y los reintentos reutilizan la baseline con la misma `change_request_id` (índice único sparse). La operación no afirma garantizar inmutabilidad frente a escrituras directas fuera de los servicios de planificación y cambio.

### Historia 3 · Seguimiento de riesgos y lecciones en curso (P2)
1. El gerente actualiza el estado de los riesgos de la spec 006 (abierto, en seguimiento, materializado o cerrado); un riesgo materializado puede generar un incidente (spec 007) → `seguimiento_riesgos`.
2. El gerente registra lecciones aprendidas a medida que surgen (situación, qué funcionó o no, recomendación, dominio PMBOK) → `lecciones_en_curso`.

## Requisitos funcionales
- **FR-001:** `EvmService` puro (sin acceso a la base de datos) que recibe BAC, PV, EV y AC y devuelve los indicadores; probado con el caso de referencia y con los casos límite (AC = 0, PV = 0 → indicador "no aplica", sin división entre cero).
- **FR-002:** Lectura de PV desde la línea base (contrato de la spec 006) y de EV y AC desde `ExecutionDataService` (contrato de la spec 007).
- **FR-003:** Solicitudes de cambio con flujo de aprobación y versionado de las líneas base.
- **FR-004:** Instantáneas de EVM guardadas (las usa la spec 010 para tendencias).
- **FR-005:** Todo auditado.

## Criterios de éxito
- **SC-001:** Cobertura del 100 % en `EvmService`.
- **SC-002:** Test: aprobar un cambio crea la versión N+1 y conserva la N.

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Quién aprueba los cambios? → R: El Superadmin, igual que los pasos de fase (no se crea un rol de comité).
- P: ¿EAC con qué método? → R: BAC/CPI por defecto; mostrar también EAC = AC + (BAC − EV) como alternativa informativa.
- P: ¿En qué fase se usa? → R: El EVM está disponible desde Ejecución, pero sus entregables son de la fase Seguimiento y control.

## Notas para `/speckit.plan`
- Empieza por `EvmService` + tests (no depende de nada). Luego coordina con Cristina los contratos de 006 y 007.
- Colecciones: `change_requests`, `evm_snapshots`, `lessons_learned`. Las versiones de línea base van en `baselines` (definida en la 006).
- Vista: `resources/views/phases/seguimiento_control.blade.php`; `auto=true` en sus claves.
- Skill `senior-architect` para el ADR del versionado de las líneas base.

## Cierre verificado

- **SC-001:** `EvmServiceTest.php` con Xdebug cubrió 43/43 líneas y 6/6 métodos (100 %).
- **SC-002:** las pruebas de solicitudes de cambio confirman que aprobar crea N+1 y conserva intacta N.
- La suite de seguimiento/control, regresiones seleccionadas 006/007, Pint y PHPStan pasan; el detalle reproducible de comandos y resultados consta en `tasks.md`.
