# Plan técnico: Fase de Cierre (Spec 009)

- **Stack:** Laravel 12 + MongoDB (`mongodb/laravel-mongodb` ^5.4) + Blade + Tailwind + PHPUnit + Larastan nivel 6.
- **Arquitectura y aislamiento entre ramas:**
  - `App\Models\ProjectClosure` (`project_closures`): almacena la confirmación de aceptación formal, la instantánea comparativa del informe final frente a la última línea base (alcance, cronograma/SPI, costo/CPI, calidad/incidentes), la conclusión del gerente y el flujo de solicitud/aprobación de cierre por la PMO.
  - `App\Models\ConsolidatedLesson` (`consolidated_lessons`): almacena las lecciones consolidadas al cierre (qué salió bien, qué mejorar, recomendación y dominio PMBOK) y alimenta el repositorio de consulta del portafolio para proyectos cerrados.
  - Lectura desacoplada de `change_requests` y `lessons_learned` (Spec 008) mediante consultas directas a MongoDB para evitar conflictos de fusión con la rama `008-seguimiento-control`.
  - `App\Services\SimplePdfService`: generador ligero de PDF 1.4 en PHP puro para descargar el informe final sin dependencias externas adicionales.