# Especificación: Base técnica y pipeline de calidad

**Rama:** `001-base-y-ci` · **Responsable:** Camilo Velepucha · **Iteración:** 1 (MVP) · **Estado:** Implementada
**Entrada:** "Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse…" (plan.md §4, spec 001)

## Escenarios de usuario y pruebas

### Historia 1 · Retroalimentación automática en cada PR (Prioridad P1)
Como integrante del equipo, al abrir un Pull Request quiero recibir automáticamente un resumen de calidad para saber, sin revisar logs, si mi cambio puede integrarse.

**Por qué P1:** es la condición de "terminado" de todas las demás specs (constitución, principio V).
**Prueba independiente:** abrir un PR con un cambio trivial y comprobar que aparece el comentario.

**Escenarios de aceptación**
1. **Dado** un PR abierto contra `main`, **cuando** termina el pipeline, **entonces** el PR tiene un comentario con: estado del análisis estático, resumen de tests, porcentaje de cobertura y estado del Quality Gate con un enlace al detalle.
2. **Dado** un PR que ya tiene el comentario, **cuando** se sube un commit nuevo, **entonces** el comentario se actualiza (no se duplica).
3. **Dado** un PR cuyo Quality Gate falla, **cuando** termina el pipeline, **entonces** el check obligatorio queda en rojo y el merge está bloqueado.

### Historia 2 · Entorno local con un solo comando (Prioridad P2)
Como integrante nuevo quiero levantar todo el sistema con un comando para empezar a trabajar en mi spec sin configurar nada a mano.

**Escenarios de aceptación**
1. **Dado** un equipo con Docker, **cuando** ejecuta `docker compose up -d --build`, **entonces** la aplicación responde en `http://localhost:8000` con datos de demostración.
2. **Dado** el sistema en marcha, **cuando** se abre `/estado`, **entonces** se ve el nombre, la versión, el entorno y si la base de datos está conectada.

### Casos límite
- Base de datos caída → `/estado` responde 503 y muestra "Sin conexión".
- PR desde un fork (sin permisos de escritura) → el pipeline se ejecuta; el comentario puede no publicarse (limitación de GitHub).
- Secreto de SonarQube sin configurar → el comentario lo indica como "No configurado" en lugar de fallar en silencio.

## Requisitos

### Funcionales
- **FR-001:** Cada PR contra `main` ejecuta, en orden: build y análisis estático, tests con cobertura y análisis de calidad con Quality Gate.
- **FR-002:** El Quality Gate es bloqueante: si falla, el check requerido falla.
- **FR-003:** El PR recibe un único comentario automático que se actualiza en cada ejecución, con tests, cobertura y estado del Quality Gate con enlace.
- **FR-004:** El sistema se levanta en local con un único comando e incluye la base de datos.
- **FR-005:** Existe una página pública de estado (HTML y JSON) que comprueba la conexión a la base de datos.
- **FR-006:** El estilo y el análisis estático del código se verifican automáticamente.

### Entidades clave
Ninguna de negocio. Artefactos: workflow de CI, configuración de SonarQube, imagen de contenedor.

## Criterios de éxito
- **SC-001:** El 100 % de los PR contra `main` muestra el comentario automático.
- **SC-002:** Un PR con el Quality Gate en rojo no puede integrarse.
- **SC-003:** Un integrante nuevo tiene el sistema funcionando en menos de 10 minutos.
- **SC-004:** El pipeline completo tarda menos de 15 minutos.

## Aclaraciones (`/speckit.clarify`)
### Sesión 2026-12-06
- P: ¿SonarQube propio o SonarCloud? → R: El pipeline admite los dos con los secretos `SONAR_TOKEN` y `SONAR_HOST_URL` (por defecto SonarCloud, gratuito para repositorios públicos). En local se ofrece SonarQube Community con el perfil `sonar` de Docker Compose.
- P: ¿Quién configura la protección de rama? → R: El dueño del repositorio, marcando como obligatorios los checks "SonarQube Quality Gate" y "Tests y cobertura" (pasos en `quickstart.md`).
- P: ¿Qué cobertura mínima? → R: 80 % en Services y Policies (constitución IV); el comentario muestra la cobertura global y la marca en verde a partir del 80 %.
