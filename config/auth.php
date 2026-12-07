<?php

use App\Models\User;

return [
    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],

    // Los tokens de recuperación se guardan en caché (Laravel 12) para no depender
    // de una tabla relacional "password_reset_tokens".
    'passwords' => [
        'users' => [
            'driver' => 'cache',
            'store' => env('PASSWORD_RESET_STORE', 'file'),
            'provider' => 'users',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

    // Intentos de POST /login por minuto e IP.
    'login_rate_limit' => (int) env('LOGIN_RATE_LIMIT', 10),
];
