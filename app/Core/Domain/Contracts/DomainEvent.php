<?php

namespace App\Core\Domain\Contracts;

use DateTimeImmutable;

interface DomainEvent
{
    public function eventId(): string;

    public function occurredAt(): DateTimeImmutable;

    public function eventName(): string;

    public function payload(): array;
}
