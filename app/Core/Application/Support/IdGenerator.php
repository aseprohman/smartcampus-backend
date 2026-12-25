<?php

namespace App\Core\Application\Support;

use Illuminate\Support\Str;

final class IdGenerator
{
    public static function uuid(): string
    {
        return (string) Str::uuid();
    }

    public static function orderedUuid(): string
    {
        return (string) Str::orderedUuid();
    }

    public static function ulid(): string
    {
        return (string) Str::ulid();
    }
}
