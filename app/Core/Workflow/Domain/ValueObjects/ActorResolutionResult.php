<?php

namespace App\Core\Workflow\Domain\ValueObjects;

final readonly class ActorResolutionResult
{
    /** @param list<ActorCandidate> $candidates */
    public function __construct(public array $candidates) {}

    /** @return array<int, ActorCandidate> */
    public function indexed(): array
    {
        $indexed = [];
        foreach ($this->candidates as $candidate) {
            $indexed[$candidate->userId] = $candidate;
        }

        return $indexed;
    }
}
