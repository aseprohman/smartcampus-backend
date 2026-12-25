<?php

namespace App\Core\Shared\Traits;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

trait InteractsWithUuid
{
    use HasUuids;

    public function getKeyType(): string
    {
        return 'string';
    }

    public function getIncrementing(): bool
    {
        return false;
    }
}
