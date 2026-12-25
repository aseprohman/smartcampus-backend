<?php

return [
    'slow_query_threshold_ms' => env('SLOW_QUERY_THRESHOLD_MS', 500),

    'api' => [
        'default_per_page' => env('API_DEFAULT_PER_PAGE', 15),
        'max_per_page' => env('API_MAX_PER_PAGE', 10000000),
    ],

    'security_headers' => [
        'enabled' => env('SECURITY_HEADERS_ENABLED', true),
    ],
];
