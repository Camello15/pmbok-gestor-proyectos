# Quickstart de desarrollo: Spec 005

## Preparación

Usar el entorno del proyecto descrito en `docs/GUIA-CONTINUACION.md` y `specs/001-base-y-ci/quickstart.md`. Se requieren las variables MongoDB de pruebas y las extensiones PHP indicadas allí.

## Recorrido funcional esperado tras la implementación

1. Iniciar sesión como Superadmin y abrir `/`: debe aparecer el CMI del portafolio con conteos por estado, fases, gerentes, alertas y aprobaciones pendientes.
2. Abrir un proyecto desde el resumen: debe navegar a `/proyectos/{project}/cmi` y mostrar KPIs coherentes con la ficha del proyecto.
3. Iniciar sesión como gerente: `/` debe mostrar únicamente proyectos asignados.
4. Intentar abrir por URL el CMI de un proyecto asignado a otro gerente: la respuesta debe ser 403.
5. Verificar el gráfico de barras junto a su tabla textual equivalente.

## Pruebas de desarrollo (cuando se implemente)

```bash
vendor/bin/phpunit --filter ScorecardServiceTest
vendor/bin/phpunit --filter ScorecardTest
```

Los nombres de filtros son sugeridos para las clases previstas; deben alinearse con los nombres finalmente elegidos por el plan de tareas.

## Medición SC-002

Con Prometheus y Grafana de la Spec 011 activos, generar solicitudes a `/` con una base de prueba de cinco proyectos y revisar la duración HTTP del patrón de ruta `/`. El límite requerido es menor de un segundo. Antes de usar la medición como criterio reproducible, acordar el estadístico y ventana; el SC-002 no los determina.
