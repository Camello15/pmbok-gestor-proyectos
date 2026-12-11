# Spec 001 · imagen de la aplicación (desarrollo, CI efímero y producción académica)

# 1) Recursos front-end (Tailwind + Vite)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
# Versiones fijadas por el lock y sin scripts de instalación de terceros.
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

# 2) Dependencias PHP
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs --no-interaction

# 3) Imagen final
FROM php:8.4-cli-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends libssl-dev libzip-dev unzip curl \
    && pecl install mongodb apcu \
    && docker-php-ext-enable mongodb apcu \
    && docker-php-ext-install zip opcache \
    && rm -rf /var/lib/apt/lists/* /tmp/pear
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
# Copia explícita de lo que la aplicación necesita en ejecución (sin .env, tests, docs ni configuración de CI).
COPY artisan composer.json composer.lock .env.example ./
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY docker ./docker
COPY lang ./lang
COPY public ./public
COPY resources ./resources
COPY routes ./routes
COPY storage ./storage
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod +x docker/entrypoint.sh

USER www-data
EXPOSE 8000
HEALTHCHECK --interval=15s --timeout=3s --start-period=20s CMD curl -fsS -H "Accept: application/json" http://localhost:8000/estado || exit 1
ENTRYPOINT ["docker/entrypoint.sh"]
