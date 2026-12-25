<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class ActorCandidate
{
    /** @param array<string, mixed> $evidence */
    public function __construct(public int $userId, public array $evidence = []) {}
}
