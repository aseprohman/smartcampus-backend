<?php

return [
    'guard' => env('PASSPORT_GUARD', 'web'),

    'middleware' => [
        'request.id',
        'security.headers',
    ],

    'path' => env('PASSPORT_PATH', 'api/iam/oauth'),

    'private_key' => env('PASSPORT_PRIVATE_KEY'),

    'public_key' => env('PASSPORT_PUBLIC_KEY'),

    'connection' => env('PASSPORT_CONNECTION'),
];
