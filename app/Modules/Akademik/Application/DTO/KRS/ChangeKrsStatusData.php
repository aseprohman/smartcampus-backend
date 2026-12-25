<?php

namespace App\Modules\Akademik\Application\DTO\KRS;

final readonly class ChangeKrsStatusData
{
    public function __construct(public string $notes) {}
}
