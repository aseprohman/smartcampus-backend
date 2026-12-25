<?php

return [
    'reservation_ready_expiry_hours' => (int) env('LIBRARY_RESERVATION_READY_EXPIRY_HOURS', 48),
    'queue_connection' => env('LIBRARY_QUEUE_CONNECTION', 'redis'),
    'queue' => env('LIBRARY_QUEUE', 'library'),
    'finance_auto_publish' => (bool) env('LIBRARY_FINANCE_AUTO_PUBLISH', false),
    'public_cache_ttl_seconds' => (int) env('LIBRARY_PUBLIC_CACHE_TTL_SECONDS', 300),
    'popular_default_period' => env('LIBRARY_POPULAR_DEFAULT_PERIOD', '90d'),
    'public_catalog_per_page' => (int) env('LIBRARY_PUBLIC_CATALOG_PER_PAGE', 20),
    'public_rate_limit_per_minute' => (int) env('LIBRARY_PUBLIC_RATE_LIMIT_PER_MINUTE', 120),
    'repository_disk' => env('LIBRARY_REPOSITORY_DISK', env('FILESYSTEM_DISK', 'local')),
    'repository_max_upload_kb' => (int) env('LIBRARY_REPOSITORY_MAX_UPLOAD_KB', 102400),
];
