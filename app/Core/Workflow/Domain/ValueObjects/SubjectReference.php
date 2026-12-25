<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class SubjectReference
{
    public function __construct(public string $type, public string $id) {}
}
