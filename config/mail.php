<?php

return [
    'default' => env('MAIL_MAILER', 'log'),
    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'no-reply@gestor-pmbok.local'),
        'name' => env('MAIL_FROM_NAME', 'Gestor PMBOK'),
    ],
];
