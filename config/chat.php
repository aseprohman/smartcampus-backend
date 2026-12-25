<?php

return [
    'enabled' => env('CHAT_ENABLED', true),
    'mongo_connection' => env('CHAT_MONGO_CONNECTION', 'mongodb'),
    'realtime' => [
        'enabled' => env('CHAT_REALTIME_ENABLED', true),
        'broadcast_connection' => env('CHAT_BROADCAST_CONNECTION', env('BROADCAST_CONNECTION', 'log')),
    ],
    'redis_store' => 'chat',
    'redis_connection' => env('CHAT_REDIS_CONNECTION', 'chat'),
    'redis_prefix' => 'superapps:chat',
    'messages' => [
        'max_length' => 5000,
        'page_size' => 30,
        'max_page_size' => 100,
        'delete_window_minutes' => (int) env('CHAT_DELETE_WINDOW_MINUTES', 30),
        'rate_limit' => (int) env('CHAT_MESSAGE_RATE_LIMIT_PER_MINUTE', 60),
    ],
    'typing' => ['ttl_seconds' => 8, 'rate_limit' => 30],
    'support' => [
        'session_ttl_minutes' => (int) env('CHAT_SUPPORT_SESSION_TTL_MINUTES', 1440),
        'rate_limit' => (int) env('CHAT_PUBLIC_RATE_LIMIT_PER_MINUTE', 30),
        'workspaces' => ['operator', 'student', 'lecturer', 'lms', 'pmb', 'public'],
    ],
    'attachments' => [
        'enabled' => true,
        'file_category_id' => (int) env('CHAT_FILE_CATEGORY_ID', 0),
        'max_files' => 5,
        'max_size_bytes' => (int) env('CHAT_ATTACHMENT_MAX_SIZE_BYTES', 10 * 1024 * 1024),
        'pending_ttl_minutes' => (int) env('CHAT_ATTACHMENT_PENDING_TTL_MINUTES', 60),
        'allowed_mime_types' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'CHAT_ATTACHMENT_MIME_TYPES',
            'image/jpeg,image/png,image/webp,application/pdf,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ))))),
        'public_support_allowed_mime_types' => array_values(array_filter(array_map('trim', explode(',', (string) env('CHAT_PUBLIC_ATTACHMENT_MIME_TYPES', 'image/jpeg,image/png,image/webp,application/pdf,text/plain'))))),
    ],
    'queues' => [
        'connection' => env('CHAT_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'redis')),
        'chat' => env('CHAT_QUEUE', 'chat'),
        'broadcasting' => env('CHAT_BROADCAST_QUEUE', 'broadcasting'),
        'notifications' => env('CHAT_NOTIFICATION_QUEUE', 'notifications'),
        'maintenance' => env('CHAT_MAINTENANCE_QUEUE', 'maintenance'),
    ],
    'broadcast_read_receipts' => (bool) env('CHAT_BROADCAST_READ_RECEIPTS', true),
];
