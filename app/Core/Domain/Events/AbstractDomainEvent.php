<?php

namespace App\Core\Domain\Events;

use App\Core\Application\Support\IdGenerator;
use App\Core\Domain\Contracts\DomainEvent;
use DateTimeImmutable;

abstract readonly class AbstractDomainEvent implements DomainEvent
{
    private string $eventId;

    private DateTimeImmutable $occurredAt;

    public function __construct()
    {
        $this->eventId = IdGenerator::uuid();
        $this->occurredAt = new DateTimeImmutable();
    }

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function eventName(): string
    {
        return static::class;
    }

    abstract public function payload(): array;
}
