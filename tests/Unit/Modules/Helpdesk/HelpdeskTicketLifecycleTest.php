<?php

namespace Tests\Unit\Modules\Helpdesk;

use App\Modules\Helpdesk\Domain\Services\HelpdeskTicketLifecycle;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HelpdeskTicketLifecycleTest extends TestCase
{
    #[DataProvider('allowedTransitions')]
    public function test_it_allows_supported_transitions(string $from, string $to): void
    {
        self::assertTrue((new HelpdeskTicketLifecycle)->canTransition($from, $to));
    }

    public function test_it_rejects_terminal_and_unknown_transitions(): void
    {
        $rules = new HelpdeskTicketLifecycle;
        self::assertFalse($rules->canTransition('closed', 'in_progress'));
        self::assertFalse($rules->canTransition('cancelled', 'open'));
        self::assertFalse($rules->canTransition('unknown', 'resolved'));
    }

    public static function allowedTransitions(): array
    {
        return [
            ['open', 'assigned'], ['open', 'in_progress'], ['assigned', 'in_progress'],
            ['in_progress', 'waiting_requester'], ['in_progress', 'resolved'],
            ['waiting_requester', 'in_progress'], ['resolved', 'in_progress'], ['resolved', 'closed'],
        ];
    }
}
