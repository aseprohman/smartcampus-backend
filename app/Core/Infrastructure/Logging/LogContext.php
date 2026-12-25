<?php

namespace App\Core\Infrastructure\Logging;

use Illuminate\Support\Facades\Log;

final class LogContext
{
    public static function add(array $context): void
    {
        Log::withContext($context);
    }

    public static function requestId(?string $requestId): void
    {
        if ($requestId !== null) {
            Log::withContext(['request_id' => $requestId]);
        }
    }

    public static function userId(null|int|string $userId): void
    {
        if ($userId !== null) {
            Log::withContext(['user_id' => $userId]);
        }
    }

    public static function module(string $module): void
    {
        Log::withContext(['module' => $module]);
    }
}
