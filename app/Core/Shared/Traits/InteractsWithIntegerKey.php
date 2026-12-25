<?php

namespace App\Core\Shared\Traits;

trait InteractsWithIntegerKey
{
    public function getKeyType(): string
    {
        return 'int';
    }

    public function getIncrementing(): bool
    {
        return true;
    }
}
