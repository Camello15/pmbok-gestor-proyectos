# Especificación: Fase de Cierre

**Rama:** `009-fase-cierre` · **Responsable:** Cristina Feijo · **Iteración:** 3 · **Depende de:** 008
**Estado:** ✅ Especificada y aclarada → **siguiente paso: `/speckit.plan`** (cuando 008 esté integrada)
**Dominios PMBOK 7:** Entrega · Medición
**Entrada:** "Para cerrar un proyecto el gerente debe confirmar que todos los entregables fueron aceptados…" (plan.md §4, spec 009)

## Escenarios de usuario y pruebas

### Historia 1 · Verificar la aceptación formal (P1)
1. **Dado** un proyecto en Cierre, **cuando** el gerente abre la lista de verificación, **entonces** ve cada entregable del cliente (spec 007) con su estado y si hay solicitudes de cambio pendientes (spec 008).
2. **Dado** todos los entregables aceptados y ningún cambio pendiente, **cuando** el gerente confirma la aceptación formal, **entonces** se completa `aceptacion_formal`.
3. **Dado** algún entregable sin aceptar o un cambio pendiente, **entonces** la confirmación está deshabilitada y se explica por qué.

### Historia 2 · Informe final (P1)
1. **Dado** el proyecto, **cuando** el gerente genera el informe final, **entonces** compara lo real con la última línea base en **alcance** (entregables planificados frente a aceptados), **cronograma** (fecha de fin planificada frente a real, SPI final), **costo** (BAC frente a AC final, CPI final) y **calidad** (criterios cumplidos, incidentes), y añade una conclusión escrita por el gerente → `informe_final`.
2. El informe se puede descargar en PDF (reutilizando la exportación de la spec 010 si ya existe).

### Historia 3 · Lecciones aprendidas consolidadas (P1)
1. **Dado** las lecciones registradas durante el proyecto (spec 008), **cuando** el gerente las revisa y consolida (qué salió bien, qué mejorar, recomendación, dominio PMBOK), **entonces** se completa `lecciones_aprendidas`.
2. **Dado** un proyecto cerrado, **entonces** sus lecciones son consultables por los gerentes de otros proyectos en un repositorio de lecciones del portafolio (solo lectura).

### Historia 4 · Aprobar el cierre y archivar (P1)
1. **Dado** los 3 entregables de Cierre completos, **cuando** el gerente solicita el cierre y el Superadmin lo aprueba con un comentario, **entonces** `status = cerrado`, el proyecto queda en solo lectura y sigue contando en el CMI del portafolio.
2. **Dado** un proyecto cerrado, **cuando** cualquier usuario intenta editar algo, **entonces** el sistema lo impide (ya lo garantizan `Project::isReadOnly()` y `ProjectPolicy::manage`).

## Requisitos funcionales
- **FR-001:** Lista de verificación de cierre con bloqueo si hay entregables sin aceptar o cambios pendientes.
- **FR-002:** Informe final con las 4 comparaciones frente a la línea base y la conclusión.
- **FR-003:** Lecciones aprendidas consolidadas y repositorio del portafolio.
- **FR-004:** Aprobación del cierre por la PMO con el mismo patrón de solicitud y decisión de la spec 003.
- **FR-005:** Archivo en solo lectura; todo auditado.

## Criterios de éxito
- **SC-001:** Test: no se puede cerrar con un entregable sin aceptar ni con un cambio pendiente.
- **SC-002:** Test: tras el cierre, todas las rutas de escritura del proyecto responden 403.

## Aclaraciones
### Sesión 2026-12-06 (preparada por Camilo)
- P: ¿Reutilizar el flujo de aprobación de la spec 003? → R: Sí, como patrón: añadir a `PhaseService` un método `requestClosure`/`approveClosure` o un servicio `ClosureService` con la misma estructura de transiciones (`from: cierre`, `to: cerrado`). Decidir en el plan.
- P: ¿Se puede reabrir un proyecto cerrado? → R: No en este alcance.

## Notas para `/speckit.plan`
- Depende de los datos de 007 (entregables del cliente) y 008 (cambios, EVM, lecciones). Coordinar con Bryan los servicios de lectura.
- `auto=true` para `aceptacion_formal`, `informe_final` y `lecciones_aprendidas`; vista `resources/views/phases/cierre.blade.php`.
