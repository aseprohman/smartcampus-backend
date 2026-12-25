<?php

return [
    // API routes keep their existing `api/iam` contract. Internal monitoring pages
    // are loaded separately through `web` middleware under `/iam`.
    'route_prefix' => env('IAM_ROUTE_PREFIX', 'api/iam'),
    'route_name_prefix' => env('IAM_ROUTE_NAME_PREFIX', 'iam.'),
    'auth_guard' => env('IAM_AUTH_GUARD', 'api'),
    'auth_provider' => env('IAM_AUTH_PROVIDER', 'users'),
    'auth_driver' => env('IAM_AUTH_DRIVER', env('AUTH_GUARD', 'web')),
    'sso_enabled' => env('IAM_SSO_ENABLED', false),
    'mfa_enabled' => (bool) env('IAM_MFA_ENABLED', false),
    'mfa_required' => (bool) env('IAM_MFA_REQUIRED', false),
    'mfa_max_attempts' => (int) env('IAM_MFA_MAX_ATTEMPTS', 5),
    'mfa_challenge_ttl_minutes' => (int) env('IAM_MFA_CHALLENGE_TTL_MINUTES', 10),
    'login_snapshot_cache_ttl_minutes' => (int) env('IAM_LOGIN_SNAPSHOT_CACHE_TTL_MINUTES', 120),
    'cache_ttl' => (int) env('IAM_PERMISSION_CACHE_TTL', 900),
    'permission_cache_ttl' => (int) env('IAM_PERMISSION_CACHE_TTL', 900),
    'route_permission_cache_ttl' => (int) env('IAM_ROUTE_PERMISSION_CACHE_TTL', 3600),
    'cache' => [
        'ttl_seconds' => (int) env('IAM_CACHE_TTL_SECONDS', env('IAM_CACHE_TTL', env('IAM_PERMISSION_CACHE_TTL', 900))),
        'route_permission_ttl_seconds' => (int) env('IAM_ROUTE_PERMISSION_CACHE_TTL_SECONDS', env('IAM_ROUTE_PERMISSION_CACHE_TTL', 3600)),
        'prefix_env' => env('IAM_CACHE_ENV_CODE'),
    ],
    'session_lifetime_minutes' => (int) env('IAM_SESSION_LIFETIME_MINUTES', 120),
    'session_remember_me_lifetime_minutes' => (int) env('IAM_SESSION_REMEMBER_ME_LIFETIME_MINUTES', 43200),
    'web_monitoring' => [
        'enabled' => (bool) env('IAM_WEB_MONITORING_ENABLED', true),
        'guest_access' => [
            'enabled' => (bool) env('IAM_WEB_MONITORING_GUEST_ACCESS_ENABLED', false),
            'local_only' => (bool) env('IAM_WEB_MONITORING_GUEST_ACCESS_LOCAL_ONLY', true),
            'packages' => array_values(array_filter(array_map(
                static fn (string $value): string => strtolower(trim($value)),
                explode(',', (string) env('IAM_WEB_MONITORING_GUEST_ACCESS_PACKAGES', 'horizon,pulse'))
            ))),
        ],
        'superuser_role_codes' => array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', (string) env('IAM_WEB_SUPERUSER_ROLE_CODES', 'super_admin'))
        ))),
        'allowed_usernames' => array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', (string) env('IAM_WEB_SUPERUSER_USERNAMES', ''))
        ))),
        'allowed_emails' => array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', (string) env('IAM_WEB_SUPERUSER_EMAILS', ''))
        ))),
        'packages' => [
            'horizon' => [
                'enabled' => (bool) env('HORIZON_ENABLED', true),
                'path' => trim((string) env('HORIZON_PATH', 'horizon'), '/'),
            ],
            'pulse' => [
                'enabled' => (bool) env('PULSE_ENABLED', true),
                'path' => trim((string) env('PULSE_PATH', 'pulse'), '/'),
            ],
            'sentry' => [
                'dsn' => env('SENTRY_LARAVEL_DSN'),
                'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0.0),
                'profiles_sample_rate' => (float) env('SENTRY_PROFILES_SAMPLE_RATE', 0.0),
                'test_event_enabled' => (bool) env('IAM_SENTRY_TEST_EVENT_ENABLED', false),
            ],
            'uptime_kuma' => [
                'enabled' => (bool) env('UPTIME_KUMA_ENABLED', false),
                'public_status_url' => env('UPTIME_KUMA_PUBLIC_STATUS_URL'),
                'api_url' => env('UPTIME_KUMA_API_URL'),
                'api_token' => env('UPTIME_KUMA_API_TOKEN'),
                'cache_ttl_seconds' => (int) env('UPTIME_KUMA_CACHE_TTL_SECONDS', 60),
            ],
        ],
    ],
    'super_admin' => [
        'role_code' => strtolower(trim((string) env('IAM_SUPER_ADMIN_ROLE_CODE', 'super_admin'))),
        'user_type' => strtolower(trim((string) env('IAM_SUPER_ADMIN_USER_TYPE', 'super_admin'))),
    ],
    'login' => [
        'max_attempts' => (int) env('IAM_LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => (int) env('IAM_LOGIN_DECAY_SECONDS', 900),
    ],
    'cache_invalidation' => [
        'queue_connection' => env('IAM_CACHE_INVALIDATION_QUEUE_CONNECTION', env('QUEUE_CONNECTION', env('AUDIT_QUEUE_CONNECTION', 'redis'))),
        'queue' => env('IAM_CACHE_INVALIDATION_QUEUE', env('AUDIT_QUEUE_NAME', 'audit')),
        'idempotency_ttl_seconds' => (int) env('IAM_CACHE_INVALIDATION_IDEMPOTENCY_TTL_SECONDS', 86400),
    ],
    'cache_observability' => [
        'enabled' => (bool) env('IAM_CACHE_OBSERVABILITY_ENABLED', false),
        'sample_rate' => (float) env('IAM_CACHE_OBSERVABILITY_SAMPLE_RATE', 0.05),
        'collection' => env('IAM_CACHE_OBSERVABILITY_COLLECTION', 'diagnostic_events'),
    ],
    'public_route_names' => [
        'iam.auth.login',
        'iam.auth.verify-mfa',
        'iam.auth.refresh',
        'iam.oauth.tokens.refresh-legacy',
        'iam.sso.providers',
        'iam.sso.authorize',
        'iam.sso.redirect',
        'iam.sso.provider-callback',
        'iam.sso.provider-callback.mobile',
        'iam.sso.callback',
    ],
    'sso' => [
        'state_ttl_seconds' => (int) env('IAM_SSO_STATE_TTL_SECONDS', 600),
    ],
    'login_max_attempt' => (int) env('IAM_LOGIN_MAX_ATTEMPT', 5),
    'login_lockout_minutes' => (int) env('IAM_LOGIN_LOCKOUT_MINUTES', 30),
    'audit_detail_queue' => env('IAM_AUDIT_DETAIL_QUEUE', 'audit'),
    'security_event_queue' => env('IAM_SECURITY_EVENT_QUEUE', 'audit'),
    'token_cleanup_enabled' => env('IAM_TOKEN_CLEANUP_ENABLED', true),
    'passport' => [
        'enabled' => env('IAM_PASSPORT_ENABLED', true),
        'password_grant_enabled' => env('IAM_PASSPORT_PASSWORD_GRANT_ENABLED', true),
        'user_provider' => env('IAM_PASSPORT_USER_PROVIDER', 'passport_users'),
        'password_client_id' => env('PASSPORT_PASSWORD_CLIENT_ID'),
        'password_client_secret' => env('PASSPORT_PASSWORD_CLIENT_SECRET'),
        'access_token_ttl_minutes' => (int) env('IAM_ACCESS_TOKEN_TTL_MINUTES', env('IAM_PASSPORT_ACCESS_TOKEN_TTL_MINUTES', 1440)),
        'refresh_token_ttl_days' => (int) env('IAM_REFRESH_TOKEN_TTL_DAYS', env('IAM_PASSPORT_REFRESH_TOKEN_TTL_DAYS', 30)),
        'personal_access_token_ttl_days' => (int) env('IAM_PASSPORT_PERSONAL_ACCESS_TOKEN_TTL_DAYS', 180),
        'password_client_name' => env('IAM_PASSPORT_PASSWORD_CLIENT_NAME', 'Superapps Kampus IAM Password Client'),
    ],
];
