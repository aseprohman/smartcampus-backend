<?php

return [
    'generator' => [
        'timeout' => (int) env('JADWAL_GENERATOR_TIMEOUT', 3600),
        'connect_timeout' => (int) env('JADWAL_GENERATOR_CONNECT_TIMEOUT', 10),
        'retry_times' => (int) env('JADWAL_GENERATOR_RETRY_TIMES', 0),
        'retry_sleep_ms' => (int) env('JADWAL_GENERATOR_RETRY_SLEEP_MS', 10000),
        'job_store' => env('JADWAL_GENERATOR_JOB_STORE', 'redis'),
        'result_ttl_seconds' => (int) env('JADWAL_GENERATOR_RESULT_TTL_SECONDS', 3600),
        'queue_connection' => env('JADWAL_GENERATOR_QUEUE_CONNECTION', 'jadwal-generator'),
        'queue' => env('JADWAL_GENERATOR_QUEUE', 'jadwal-generator'),
        'job_timeout' => (int) env('JADWAL_GENERATOR_JOB_TIMEOUT', 3600),
    ],
];
