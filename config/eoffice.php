<?php

return [
    'queue_connection' => env('EOFFICE_QUEUE_CONNECTION', 'redis'),
    'delivery_queue' => env('EOFFICE_DELIVERY_QUEUE', 'eoffice-delivery'),
    'inbound_queue' => env('EOFFICE_INBOUND_QUEUE', 'eoffice-inbound'),
    'lock_store' => env('EOFFICE_LOCK_STORE', env('CACHE_STORE', 'redis')),
    'inbound_lock_seconds' => (int) env('EOFFICE_INBOUND_LOCK_SECONDS', 300),
    'outbound_provider' => env('EOFFICE_OUTBOUND_MAIL_PROVIDER', 'smtp'),
    'delivery_max_attempts' => (int) env('EOFFICE_DELIVERY_MAX_ATTEMPTS', 5),
];
