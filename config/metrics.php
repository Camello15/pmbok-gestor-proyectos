<?php

// Spec 011 · Observabilidad. Ver specs/011-observabilidad/plan.md.
return [
    // Desactivar para entornos sin necesidad de métricas.
    'enabled' => (bool) env('METRICS_ENABLED', true),

    // apcu: memoria compartida del proceso (Docker, producción).
    // memory: solo para tests; los datos no sobreviven entre peticiones.
    'storage' => env('METRICS_STORAGE', 'apcu'),

    // Si se define, /metrics exige la cabecera "Authorization: Bearer <token>".
    'token' => env('METRICS_TOKEN'),

    'namespace' => 'pmbok',

    // Cubetas del histograma de latencia en segundos.
    'buckets' => [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5],
];
