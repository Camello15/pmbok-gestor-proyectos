# Especificación: Fase de Inicio

**Rama:** `004-fase-inicio` · **Responsable:** Cristina Feijo · **Iteración:** 1 (MVP) · **Depende de:** 003
**Estado:** ✅ Implementada e integrada (plan y tareas en esta carpeta)
**Dominios PMBOK 7:** Interesados · Enfoque de desarrollo y ciclo de vida
**Entrada:** "En la fase de Inicio, el gerente de proyecto debe elaborar el acta de constitución del proyecto…" (plan.md §4, spec 004)

## Escenarios de usuario y pruebas

### Historia 1 · Elaborar el acta de constitución (P1)
Como gerente quiero redactar el acta de constitución para formalizar el proyecto y su autorización.
1. **Dado** un proyecto en Inicio asignado al gerente, **cuando** completa objetivo, justificación de negocio, alcance de alto nivel, presupuesto y fechas preliminares, sponsor, supuestos y restricciones, **entonces** el acta queda guardada en estado "borrador".
2. **Dado** un acta en borrador, **cuando** el gerente la edita, **entonces** cada cambio queda en la auditoría con los valores anterior y nuevo.
3. **Dado** campos obligatorios vacíos, **cuando** guarda, **entonces** ve los errores junto a cada campo.
4. **Dado** un acta en borrador completa, **cuando** el gerente la envía al sponsor, **entonces** pasa a "pendiente de aprobación" y ya no se puede editar.

### Historia 2 · Registrar interesados y verlos en la matriz poder/interés (P1)
1. **Dado** un proyecto en Inicio, **cuando** el gerente registra un interesado con nombre, rol u organización, poder (1-5), interés (1-5; ≥ 3 cuenta como alto) y estrategia de involucramiento, **entonces** aparece en la lista y en el cuadrante correcto de la matriz.
2. **Dado** la matriz, **cuando** se consulta, **entonces** muestra 4 cuadrantes: gestionar de cerca (poder alto, interés alto), mantener satisfecho, mantener informado y monitorear.
3. **Dado** un interesado, **cuando** se edita o elimina, **entonces** queda auditado (al eliminarlo se pide confirmación).

### Historia 3 · Aprobación del sponsor (P1)
1. **Dado** un acta pendiente de aprobación, **cuando** se registra la aprobación del sponsor (nombre, fecha y comentario), **entonces** el acta pasa a "aprobada" y se completan los entregables `acta_constitucion` y `aprobacion_sponsor`.
2. **Dado** un acta pendiente, **cuando** el sponsor la rechaza con un motivo, **entonces** vuelve a "borrador" con el motivo visible.
3. **Dado** el acta aprobada y al menos un interesado registrado, **entonces** el indicador de fase muestra Inicio completo y el gerente puede solicitar el paso a Planificación (motor de la spec 003).

### Casos límite
- Al eliminar el último interesado, `registro_interesados` vuelve a pendiente.
- El acta aprobada es de solo lectura; para cambiarla se necesita una solicitud de cambio (spec 008).
- Un gerente ajeno o el Superadmin no pueden editar (el Superadmin solo lee).

## Requisitos funcionales
- **FR-001:** Un acta por proyecto con los campos: objetivo, justificación, alcance de alto nivel, presupuesto preliminar, fecha de inicio y de fin previstas, sponsor, supuestos, restricciones, criterios de éxito de alto nivel.
- **FR-002:** Estados del acta: borrador → pendiente de aprobación → aprobada (o vuelta a borrador si se rechaza).
- **FR-003:** Registro de interesados con poder y interés y matriz de 4 cuadrantes.
- **FR-004:** La aprobación del sponsor registra quién, cuándo y el comentario.
- **FR-005:** Integración con el motor de fases: completar `acta_constitucion` y `aprobacion_sponsor` al aprobar; `registro_interesados` con al menos 1 interesado.
- **FR-006:** Todos los cambios se auditan.

## Entidades clave
- **Acta de constitución** (1 por proyecto): campos de FR-001, estado, historial de aprobación.
- **Interesado** (N por proyecto): nombre, rol u organización, contacto, poder, interés, estrategia, cuadrante calculado.

## Criterios de éxito
- **SC-001:** El gerente completa la fase de Inicio de un proyecto demo en menos de 10 minutos.
- **SC-002:** El 100 % de los cambios del acta aparece en la auditoría.
- **SC-003:** Test que comprueba que no se puede solicitar el paso a Planificación sin el acta aprobada.

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo; Cristina puede ampliarla con `/speckit.clarify`)
- P: ¿El sponsor es un usuario del sistema? → R: No. Es un interesado externo; el gerente registra su decisión (nombre, fecha, comentario y evidencia opcional). Así no se crea un tercer rol.
- P: ¿Poder e interés en escala alto/bajo o numérica? → R: Escala 1-5 para cada eje; ≥ 3 cuenta como "alto" para el cuadrante. Permite ordenar dentro del cuadrante.
- P: ¿Se sincroniza el presupuesto del acta con el del proyecto? → R: Sí: al aprobar el acta, `project.budget` toma el presupuesto preliminar del acta (auditado).

## Notas para `/speckit.plan` (de Camilo)
- Añadir al prompt base de plan.md §5: *"Integra con el motor de fases según specs/003-portafolio-fases/contracts/phase-service.md: usa ProjectPolicy::manage, PhaseService::completeDeliverable y crea resources/views/phases/inicio.blade.php. Pon auto=true en acta_constitucion, registro_interesados y aprobacion_sponsor dentro de PhaseTemplateSeeder."*
- Colecciones sugeridas: `project_charters` (1 por proyecto, `project_id` único) y `stakeholders` (`project_id` indexado). No embeberlas en `projects`.
- Rutas: `/proyectos/{project}/acta`, `/proyectos/{project}/interesados`.
- Tests mínimos: 403 de gerente ajeno, flujo borrador → aprobada, matriz por cuadrantes, entregables completados.
- Skill recomendada: `pmbok-project-management` para revisar los campos del acta.
