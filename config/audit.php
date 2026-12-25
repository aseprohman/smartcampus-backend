<?php

return [
    'enabled' => env('AUDIT_ENABLED', true),

    'summary_connection' => env('AUDIT_SUMMARY_CONNECTION', 'pgsql'),
    'detail_connection' => env('AUDIT_DETAIL_CONNECTION', 'mongodb'),

    'collections' => [
        'audit_events' => env('AUDIT_EVENTS_COLLECTION', 'audit_events'),
        'activity_logs' => env('ACTIVITY_LOGS_COLLECTION', 'activity_logs'),
        'security_events' => env('SECURITY_EVENTS_COLLECTION', 'security_events'),
        'integration_events' => env('INTEGRATION_EVENTS_COLLECTION', 'integration_events'),
        'notification_events' => env('NOTIFICATION_EVENTS_COLLECTION', 'notification_events'),
        'job_events' => env('JOB_EVENTS_COLLECTION', 'job_events'),
        'api_request_logs' => env('API_REQUEST_LOGS_COLLECTION', 'api_request_logs'),
        'diagnostic_events' => env('DIAGNOSTIC_EVENTS_COLLECTION', 'diagnostic_events'),
    ],

    'masking' => [
        'password',
        'password_confirmation',
        'token',
        'access_token',
        'refresh_token',
        'id_token',
        'api_key',
        'secret',
        'client_secret',
        'provider_token',
        'provider_code',
        'authorization_code',
        'authorization_header',
        'credential',
        'private_key',
        'otp',
    ],

    'retention' => [
        'ttl_enabled' => env('AUDIT_TTL_ENABLED', false),
        'ttl_days' => (int) env('AUDIT_TTL_DAYS', env('IAM_LOG_RETENTION_DAYS', 90)),
    ],

    'validator' => [
        'enabled' => env('AUDIT_MONGO_VALIDATOR_ENABLED', false),
        'validation_action' => env('AUDIT_MONGO_VALIDATION_ACTION', 'warn'),
        'validation_level' => env('AUDIT_MONGO_VALIDATION_LEVEL', 'moderate'),
    ],

    'api_request' => [
        'enabled' => env('AUDIT_API_REQUEST_ENABLED', true),
        'sample_rate' => (float) env('AUDIT_API_REQUEST_SAMPLE_RATE', 1),
        'exclude_paths' => [
            'api/iam/health',
        ],
    ],

    'queue' => [
        'enabled' => env('AUDIT_QUEUE_ENABLED', true),
        'connection' => env('AUDIT_QUEUE_CONNECTION', 'redis'),
        'queue' => env('AUDIT_QUEUE_NAME', 'audit'),
    ],
];
