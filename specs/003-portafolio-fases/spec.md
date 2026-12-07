# Especificación: Portafolio de proyectos y motor de fases

**Rama:** `003-portafolio-fases` · **Responsable:** Camilo Velepucha · **Iteración:** 1 (MVP) · **Estado:** Implementada
**Entrada:** "El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente…" (plan.md §4, spec 003)

## Escenarios de usuario y pruebas

### Historia 1 · Registrar proyectos y asignar gerente (P1, Superadmin)
1. **Dado** el Superadmin, **cuando** registra un proyecto con código, nombre, gerente y presupuesto preliminar, **entonces** el proyecto empieza en la fase de Inicio con los entregables de la plantilla vigente, y el alta queda auditada.
2. **Dado** un proyecto, **cuando** el Superadmin cambia su gerente, **entonces** el gerente anterior deja de verlo y el nuevo lo ve.
3. **Dado** un código repetido o un gerente inactivo, **cuando** se guarda, **entonces** se muestra un error claro junto al campo.

### Historia 2 · Consultar el portafolio (P1)
1. **Dado** el Superadmin, **cuando** abre el portafolio, **entonces** ve todos los proyectos y puede filtrarlos por fase, gerente, estado y texto.
2. **Dado** un gerente, **cuando** abre "Mis proyectos", **entonces** solo ve los suyos; si intenta abrir otro por URL recibe "acceso denegado".

### Historia 3 · Avanzar de fase con aprobación (P1)
1. **Dado** un proyecto con entregables obligatorios pendientes, **cuando** el gerente intenta solicitar el paso, **entonces** el sistema se lo impide e indica qué falta.
2. **Dado** todos los entregables obligatorios completos, **cuando** el gerente solicita el paso con un comentario opcional, **entonces** la solicitud queda pendiente para la PMO.
3. **Dado** una solicitud pendiente, **cuando** el Superadmin la aprueba con un comentario, **entonces** el proyecto pasa a la siguiente fase y se registran la fecha, el responsable y el comentario.
4. **Dado** una solicitud pendiente, **cuando** el Superadmin la rechaza con un comentario, **entonces** el proyecto sigue en la misma fase y el gerente ve el motivo.

### Historia 4 · Ver en qué fase está el proyecto y qué falta (P1)
1. **Dado** cualquier proyecto visible, **cuando** se abre su ficha, **entonces** un indicador muestra las 5 fases, la actual resaltada, cuántos entregables obligatorios están completos y la lista de los que faltan.

### Historia 5 · Configurar los entregables de cada fase (P2, Superadmin)
1. **Dado** el Superadmin, **cuando** añade un entregable a una fase indicando su dominio de desempeño y si es obligatorio, **entonces** los proyectos creados después lo incluyen.
2. **Dado** un entregable gestionado por una pantalla de fase, **cuando** el Superadmin intenta eliminarlo, **entonces** el sistema lo impide.

### Casos límite
- No se puede saltar ni retroceder de fase: solo existe el paso a la fase siguiente, siempre con aprobación.
- Solo puede haber una solicitud pendiente a la vez.
- Si un entregable se reabre después de pedir el paso, la aprobación se bloquea.
- Desde Cierre no hay paso de fase: el cierre formal es la spec 009.
- Un proyecto cerrado es de solo lectura para todos.

## Requisitos funcionales
- **FR-001:** El Superadmin da de alta y edita proyectos (código único, nombre, descripción, gerente, fechas, presupuesto preliminar, estado activo o suspendido).
- **FR-002:** Fases en orden fijo: Inicio → Planificación → Ejecución → Seguimiento y control → Cierre.
- **FR-003:** Cada fase tiene entregables configurables con nombre, dominio de desempeño PMBOK 7 y obligatoriedad.
- **FR-004:** Al crear un proyecto se copian los entregables de la plantilla; cambiar la plantilla no altera proyectos existentes.
- **FR-005:** El gerente asignado marca los entregables de la fase actual (con evidencia opcional) y solicita el paso de fase.
- **FR-006:** El Superadmin aprueba o rechaza la solicitud con un comentario obligatorio; ambas decisiones quedan en el historial y en la auditoría.
- **FR-007:** Indicador de progreso del ciclo de vida visible en la ficha del proyecto.
- **FR-008:** Toda consulta y acción se autoriza por proyecto (constitución II).
- **FR-009:** Las pantallas de fase (specs 004-009) completan sus entregables de forma automática mediante un contrato común.

## Entidades clave
- **Proyecto:** datos generales, gerente, fase actual, estado, entregables, historial de pasos de fase y fechas de inicio y fin de cada fase.
- **Entregable de plantilla:** fase, clave, nombre, dominio, obligatorio y si lo gestiona automáticamente una pantalla de fase.
- **Solicitud de paso de fase:** de, a, quién la pidió y cuándo, comentario, estado (pendiente, aprobada, rechazada), quién decidió, cuándo y comentario.

## Criterios de éxito
- **SC-001:** Ningún proyecto cambia de fase sin una aprobación registrada (tests del motor de fases).
- **SC-002:** El gerente identifica qué le falta para avanzar sin salir de la ficha del proyecto.
- **SC-003:** El Superadmin filtra el portafolio por fase o gerente en un solo paso.

## Aclaraciones
### Sesión 2026-12-06
- P: ¿Quién aprueba el paso de fase? → R: El Superadmin (PMO). El gerente solicita y la PMO decide; así el gerente no se aprueba a sí mismo.
- P: ¿"Ver en modo lectura" impide al Superadmin aprobar? → R: No. Aprobar es gobierno del portafolio, no edición de contenido. El Superadmin no edita entregables.
- P: ¿Se permite retroceder de fase? → R: No en el MVP. Si hace falta rehacer trabajo, el gerente reabre el entregable dentro de la fase o la PMO rechaza la solicitud.
- P: ¿Los cambios de plantilla afectan a proyectos en curso? → R: No; cada proyecto guarda una copia al crearse.
- P: ¿Cómo completan las specs de fase sus entregables? → R: Con `PhaseService::completeDeliverable()` y la marca `auto` de la plantilla. Ver contracts/phase-service.md.
