# Investigación: spec 001

## R1 · MongoDB con Laravel 12
- **Decisión:** paquete oficial `mongodb/laravel-mongodb` 5.x, conexión `mongodb` por defecto.
- **Motivo:** lo exige prompt.md §6. Mantiene Eloquent, Factories, Policies y validación `unique`.
- **Consecuencias:** sesiones, caché y tokens de recuperación de contraseña en ficheros (Laravel 12 admite `passwords.*.driver = cache`), para no depender de tablas SQL. Los índices se crean con una migración (`Schema` de laravel-mongodb).

## R2 · SonarQube frente a SonarCloud
- **Decisión:** el pipeline usa `SonarSource/sonarqube-scan-action@v5`, que sirve para los dos. `SONAR_HOST_URL` por defecto es `https://sonarcloud.io`.
- **Motivo:** SonarCloud es gratuito para repositorios públicos y no requiere servidor; SonarQube Community se ofrece en local (`docker compose --profile sonar up -d`).
- **Bloqueo:** `sonar.qualitygate.wait=true` + consulta a `api/qualitygates/project_status` + job obligatorio en la protección de rama.

## R3 · Comentario único en el PR
- **Decisión:** `marocchino/sticky-pull-request-comment@v2` con `header: pipeline-calidad`.
- **Alternativa:** `actions/github-script` buscando el comentario a mano → más código propio.

## R4 · Front-end sin Node en los tests
- **Decisión:** Tailwind 4 + Vite para la imagen Docker; en los tests `withoutVite()`.
- **Motivo:** el job de tests no necesita compilar assets, así es más rápido.
