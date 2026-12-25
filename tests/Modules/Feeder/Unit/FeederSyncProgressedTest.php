<?php

namespace Tests\Modules\Feeder\Unit;

use App\Modules\Feeder\Infrastructure\Broadcasting\FeederSyncProgressed;
use Tests\TestCase;

final class FeederSyncProgressedTest extends TestCase
{
    public function test_event_uses_private_run_channel_and_stable_contract(): void
    {
        config()->set('feeder.ui.queue_connection', 'sync');
        config()->set('feeder.ui.broadcast_queue', 'broadcasting');

        $event = new FeederSyncProgressed(
            '2f1e1407-fef0-42c3-884f-6a1928e059ef',
            '978ca15b-b957-4128-a2fa-d2cf5393bb1c',
            7,
            ['status' => 'RUNNING', 'overall_progress' => 42.5],
            ['status' => 'ANALYZING', 'service_name' => 'GetKRSMahasiswa'],
            'request-1',
            'fsg-1',
            ['status' => 'ANALYZING', 'expires_at' => '2026-07-29T00:00:00Z'],
        );
        $payload = $event->broadcastWith();

        self::assertSame(
            ['private-feeder.sync.2f1e1407-fef0-42c3-884f-6a1928e059ef'],
            array_map(static fn ($channel): string => $channel->name, $event->broadcastOn()),
        );
        self::assertSame('feeder.sync.progressed', $event->broadcastAs());
        self::assertSame('sync', $event->connection);
        self::assertSame('broadcasting', $event->queue);
        self::assertSame(7, $payload['sequence']);
        self::assertSame('request-1', $payload['correlation_id']);
        self::assertSame('fsg-1', $payload['group_state_id']);
        self::assertSame('ANALYZING', $payload['group_state']['status']);
        self::assertArrayHasKey('event_id', $payload);
        self::assertArrayHasKey('observed_at', $payload);
    }
}
