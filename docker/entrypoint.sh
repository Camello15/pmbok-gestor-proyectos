#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Sin APP_KEY se genera una para este contenedor (en producción defínela como secreto).
if [ -z "$APP_KEY" ]; then
    APP_KEY="$(php artisan key:generate --show --no-ansi)"
    export APP_KEY
fi

php artisan migrate --force

if [ "${SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --force
fi

# Servidor embebido de PHP: un solo proceso, de modo que APCu (métricas) es compartido.
exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
