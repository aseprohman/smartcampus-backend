<?php

namespace Tests\Unit\Modules\Helpdesk;

use App\Modules\Helpdesk\Application\Services\Sla\HelpdeskSlaService;
use App\Modules\Helpdesk\Infrastructure\Eloquent\Ticketing\HelpdeskTickets;
use App\Modules\Helpdesk\Infrastructure\Eloquent\Ticketing\HelpdeskTicketSla;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class HelpdeskSlaServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_it_reports_active_resolution_as_at_risk(): void
    {
        CarbonImmutable::setTestNow('2026-08-12 10:00:00');
        $ticket = $this->ticket('in_progress', '2026-08-12 10:30:00');

        $state = app(HelpdeskSlaService::class)->state($ticket);

        self::assertSame('at_risk', $state['state']);
        self::assertSame(1800, $state['seconds_remaining']);
    }

    public function test_paused_ticket_does_not_become_breached_while_clock_is_stopped(): void
    {
        CarbonImmutable::setTestNow('2026-08-12 15:00:00');
        $ticket = $this->ticket('waiting_requester', '2026-08-12 11:00:00', '2026-08-12 10:30:00');

        $state = app(HelpdeskSlaService::class)->state($ticket);

        self::assertSame('paused', $state['state']);
        self::assertFalse($state['resolution_breached']);
        self::assertSame(1800, $state['seconds_remaining']);
    }

    public function test_terminal_ticket_is_reported_as_completed(): void
    {
        CarbonImmutable::setTestNow('2026-08-12 15:00:00');
        $ticket = $this->ticket('resolved', '2026-08-12 11:00:00');

        $state = app(HelpdeskSlaService::class)->state($ticket);

        self::assertSame('completed', $state['state']);
        self::assertNull($state['seconds_remaining']);
    }

    private function ticket(string $status, string $resolutionDueAt, ?string $pausedAt = null): HelpdeskTickets
    {
        $ticket = new HelpdeskTickets([
            'status' => $status,
            'first_response_at' => '2026-08-12 09:15:00',
        ]);
        $sla = new HelpdeskTicketSla([
            'policy_id' => 1,
            'first_response_due_at' => '2026-08-12 09:30:00',
            'resolution_due_at' => $resolutionDueAt,
            'paused_at' => $pausedAt,
            'paused_seconds' => 0,
        ]);
        $sla->setRelation('policy', null);
        $ticket->setRelation('sla', $sla);

        return $ticket;
    }
}
