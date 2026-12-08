# Reparto del trabajo

Equipo de 3 integrantes. El reparto es **por capas**: cada persona tiene 4 specs del [`plan.md`](../plan.md) y un tema principal para el video final.

| Integrante | Specs | Capa | Tema en el video |
|---|---|---|---|
| **Camilo Velepucha** | 001, 002, 003, 011 | Plataforma: base, CI/CD, SonarQube, usuarios y roles, auditoría, portafolio, motor de fases, Prometheus y Grafana | Pipeline, Quality Gate de SonarQube, métricas de Prometheus y panel de Grafana; decisiones de arquitectura de Laravel y MongoDB |
| **Cristina Feijo** | 004, 006, 007, 009 | Ciclo de vida PMBOK: Inicio, Planificación, Ejecución y Cierre | Cómo la aplicación guía el ciclo de vida PMBOK 7 y sus dominios de desempeño |
| **Bryan Villa** | 005, 008, 010, 012 | Medición y gestión: CMI, valor ganado, cambios, UX y entrega | CMI (Balanced Scorecard), EVM, accesibilidad y la demo |

## Estado

Actualizado el 8 de diciembre de 2026. Estado contrastado con las tareas de cada Spec en la copia integrada.

Actualizado el 8 de diciembre de 2026. Estado contrastado con las tareas de cada Spec en la copia integrada.

| Spec | Responsable | Estado | Siguiente paso |
|---|---|---|---|
| 001 Base técnica y CI | Camilo | ✅ Spec, plan, tareas e implementación | Configurar los secretos de SonarQube (ver `specs/001-base-y-ci/quickstart.md`) |
| 002 Usuarios, roles y auditoría | Camilo | ✅ Spec, plan, tareas e implementación | — |
| 003 Portafolio y motor de fases | Camilo | ✅ Spec, plan, tareas e implementación | — |
| 011 Observabilidad | Camilo | ✅ Spec, plan, tareas e implementación | — |
| 004 Fase de Inicio | Cristina | ✅ Implementada e integrada | — |
| 006 Planificación | Cristina | ✅ Implementada e integrada | — |
| 007 Ejecución | Cristina | ✅ Implementada e integrada | — |
| 009 Cierre | Cristina | ✅ Implementada e integrada | — |
| 005 CMI básico | Bryan | ✅ Implementada | T021/T022 pendientes (método SC-002 y Quality Gate aplicable) |
| 008 Seguimiento y control | Bryan | ✅ Implementada y cerrada funcionalmente | — |
| 010 CMI completo | Bryan | ✅ Implementada y cerrada funcionalmente | — |
| 012 UX, accesibilidad y entrega | Bryan | 🟡 10/12 completas, 2 parciales (91,67 %) | T005/T012 parciales |

## Orden sugerido para que nadie se bloquee

```mermaid
gantt
  dateFormat YYYY-MM-DD
  title Orden de trabajo
  section Camilo
  001 002 003 011 (hecho)      :done, c1, 2026-12-06, 1d
  Soporte e integración de PRs :c2, 2026-12-07, 7d
  section Cristina
  004 Inicio                   :cr1, 2026-12-07, 2d
  006 Planificación            :cr2, after cr1, 3d
  007 Ejecución                :cr3, after cr2, 2d
  009 Cierre                   :cr4, after cr3, 2d
  section Bryan
  005 CMI básico               :b1, 2026-12-07, 2d
  008 EVM y cambios            :b2, after b1, 3d
  010 CMI completo             :b3, after b2, 2d
  012 UX y entrega             :b4, after b3, 2d
```

- **Cristina** empieza ya con 004, que solo depende de 003.
- **Bryan** empieza ya con 005 (usa los datos de fases y entregables de 003) y puede escribir el servicio de EVM de 008 con tests numéricos antes de que exista 007; cuando 007 esté lista, solo conecta las fuentes de datos (`contracts/` de 007 y 008 acordados entre ambos).
- Punto de coordinación Cristina ↔ Bryan: el formato de la línea base (006) y del costo/avance real (007) que consume el EVM (008). Está propuesto en `specs/006-fase-planificacion/spec.md` y `specs/007-fase-ejecucion/spec.md`, sección "Datos que consumen otras specs".

## Cómo continuar una spec

Lee [`docs/GUIA-CONTINUACION.md`](GUIA-CONTINUACION.md). Resumen:

1. `git checkout main && git pull`, luego `git checkout -b NNN-nombre`.
2. Abre Claude Code en el repo y ejecuta `/speckit.plan` pegando el prompt base de `plan.md` §5 (más lo indicado en la sección "Notas para el plan" de tu `spec.md`).
3. `/speckit.tasks`, `/speckit.analyze`, `/speckit.implement`.
4. Abre el PR contra `main`; el pipeline publica el comentario con tests, cobertura, Quality Gate y métricas.
