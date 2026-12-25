<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Feeder data migration connections
    |--------------------------------------------------------------------------
    |
    | Feeder remains owned by PostgreSQL. MongoDB receives a document copy for
    | feeder integration workloads and must not be treated as the source of
    | truth.
    |
    */
    'postgres_connection' => env('FEEDER_POSTGRES_CONNECTION', 'pgsql'),
    'mongo_connection' => env('FEEDER_MONGO_CONNECTION', 'mongodb'),
    'fastapi' => [
        'base_url' => env('FEEDER_FASTAPI_URL', 'http://host.containers.internal:7070'),
        'connect_timeout' => (int) env('FEEDER_FASTAPI_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('FEEDER_FASTAPI_TIMEOUT', 15),
        'poll_interval_ms' => (int) env('FEEDER_FASTAPI_POLL_INTERVAL_MS', 2000),
        'progress_interval_seconds' => (int) env(
            'FEEDER_FASTAPI_PROGRESS_INTERVAL_SECONDS',
            10,
        ),
        'max_wait_seconds' => (int) env('FEEDER_FASTAPI_MAX_WAIT_SECONDS', 3600),
        'hmac_enabled' => filter_var(
            env('FEEDER_FASTAPI_HMAC_ENABLED', false),
            FILTER_VALIDATE_BOOL,
        ),
        'hmac_secret' => env('FEEDER_FASTAPI_HMAC_SECRET'),
    ],
    'ui' => [
        'queue_connection' => env('FEEDER_UI_QUEUE_CONNECTION', 'redis'),
        'queue' => env('FEEDER_UI_QUEUE', 'feeder-monitor'),
        'broadcast_queue' => env('FEEDER_UI_BROADCAST_QUEUE', 'broadcasting'),
        'poll_interval_seconds' => (int) env('FEEDER_UI_POLL_INTERVAL_SECONDS', 3),
        'broadcast_heartbeat_seconds' => (int) env(
            'FEEDER_UI_BROADCAST_HEARTBEAT_SECONDS',
            15,
        ),
        'run_retention_days' => (int) env('FEEDER_UI_RUN_RETENTION_DAYS', 30),
        'monitor_max_seconds' => (int) env('FEEDER_UI_MONITOR_MAX_SECONDS', 86400),
        'max_year_range' => (int) env('FEEDER_UI_MAX_YEAR_RANGE', 50),
        'queue_max_processes' => (int) env('FEEDER_UI_QUEUE_MAX_PROCESSES', 4),
        'service_state_cache_store' => env('FEEDER_UI_SERVICE_STATE_CACHE_STORE', 'redis'),
        'service_state_ttl_hours' => (int) env('FEEDER_UI_SERVICE_STATE_TTL_HOURS', 24),
    ],
];
