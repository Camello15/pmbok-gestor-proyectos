<?php

// Solo se declaran las claves que cambian respecto a los valores por defecto de Laravel 12.
return [
    'name' => env('APP_NAME', 'Gestor PMBOK'),
    'version' => env('APP_VERSION', '0.1.0'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'timezone' => env('APP_TIMEZONE', 'America/Guayaquil'),
    'locale' => 'es',
    'fallback_locale' => 'es',
    'faker_locale' => 'es_ES',
];
