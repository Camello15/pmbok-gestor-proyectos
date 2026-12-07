# Lecciones aprendidas del proyecto

Registro del equipo para el video final ("qué aprendimos de la gestión de proyectos de desarrollo de software"). Cada integrante añade las suyas al terminar cada spec. Formato PMBOK 7: situación → qué pasó → recomendación → dominio de desempeño.

## Camilo Velepucha · specs 001, 002, 003 y 011

| # | Situación | Qué aprendimos | Recomendación | Dominio |
|---|---|---|---|---|
| 1 | Dividir 12 specs entre 3 personas | Repartir **por capas** (plataforma, ciclo de vida, medición) reduce los bloqueos: la plataforma se hace primero y expone contratos (`PhaseService`, `AuditService`) que los demás consumen | Definir los contratos entre specs antes de implementar y escribirlos en `contracts/` | Equipo · Planificación |
| 2 | Spec-Driven Development con Spec Kit | Separar el **qué** (`spec.md`) del **cómo** (`plan.md`) obliga a aclarar ambigüedades (¿quién aprueba el paso de fase?) antes de programar, cuando cambiar es barato | No saltarse `/speckit.clarify`; dejar las respuestas escritas en la spec | Enfoque de desarrollo y ciclo de vida |
| 3 | Pipeline de calidad desde el primer PR | Tener SonarQube y los tests en la CI desde la spec 001 convierte la calidad en una "definición de terminado" visible y no en una revisión final | Montar la CI antes que las funcionalidades | Entrega · Medición |
| 4 | Métricas de Prometheus en el PR | El rendimiento se puede medir antes del merge con un entorno efímero y una prueba de carga corta; los umbrales (p95 < 1 s, errores < 5 %) convierten "va lento" en un dato | Versionar el panel de Grafana y las alertas junto al código | Medición · Incertidumbre |
| 5 | Elegir MongoDB con Laravel | Decidir qué se embebe y qué se referencia es la decisión de diseño más importante; embeber el historial de fases hace atómico el cambio de fase | Documentar la decisión en un ADR y en `data-model.md` | Planificación |
| 6 | Herramientas locales no disponibles | No siempre se puede ejecutar todo en local; la CI como entorno de referencia reproducible evita el "en mi máquina funciona" | Que el pipeline sea la fuente de verdad para tests y calidad | Trabajo del proyecto |

## Cristina Feijo · specs 004, 006, 007 y 009
| # | Situación | Qué aprendimos | Recomendación | Dominio |
|---|---|---|---|---|
| 1 | | | | |

## Bryan Villa · specs 005, 008, 010 y 012
| # | Situación | Qué aprendimos | Recomendación | Dominio |
|---|---|---|---|---|
| 1 | | | | |

## Conclusiones del equipo (para el video)
- _Completar entre los tres al final._
