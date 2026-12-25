<?php

return [
    'title' => env('OPENAPI_TITLE', 'Superapps Kampus API'),
    'version' => env('OPENAPI_VERSION', '1.0.0'),
    'description' => env('OPENAPI_DESCRIPTION', 'Generated OpenAPI documentation for Superapps Kampus modular backend.'),

    'servers' => [
        [
            'url' => env('APP_URL', 'http://localhost'),
            'description' => env('APP_ENV', 'local'),
        ],
    ],

    'default_output_path' => base_path('storage/api-docs'),
    'default_format' => 'json',

    'module_namespace' => 'App\\Modules',
    'module_path' => app_path('Modules'),
    'api_prefix' => 'api',

    'swagger_ui' => [
        'enabled' => true,
        'route_prefix' => 'docs',
        'middleware' => ['web'],
        'cdn_css' => 'https://unpkg.com/swagger-ui-dist@5/swagger-ui.css',
        'cdn_js' => 'https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js',
    ],

    'security' => [
        'bearer' => true,
        'oauth2' => true,
        'oauth2_token_url' => '/api/iam/oauth/token',
        'oauth2_authorization_url' => '/api/iam/oauth/authorize',
    ],

    'sensitive_fields' => [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'password_hash',
        'token',
        'access_token',
        'refresh_token',
        'token_hash',
        'client_secret',
        'client_secret_hash',
        'secret',
        'otp',
        'private_key',
        'credential',
        'credentials',
        'object_key',
        'internal_path',
    ],

    'preserve_manual_fields_on_update' => [
        'summary',
        'description',
        'externalDocs',
        'deprecated',
    ],
];
