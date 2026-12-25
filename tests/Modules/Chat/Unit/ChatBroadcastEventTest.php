<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Infrastructure\Broadcasting\ChatBroadcastEvent;
use Tests\TestCase;

final class ChatBroadcastEventTest extends TestCase
{
    public function test_queue_event_targets_workspace_and_all_operator_channels_once(): void
    {
        config()->set('chat.queues.connection', 'sync');

        $event = new ChatBroadcastEvent(
            ['chat.support.queue.public', 'chat.support.queue.all', 'chat.support.queue.public'],
            'chat.support.queue.created',
            ['conversation' => ['_id' => 'conversation-1']],
            'request-1',
        );

        self::assertSame(
            ['private-chat.support.queue.public', 'private-chat.support.queue.all'],
            array_map(static fn ($channel): string => $channel->name, $event->broadcastOn()),
        );
        self::assertSame('broadcasting', $event->queue);
        self::assertSame('sync', $event->connection);
        self::assertSame('chat.support.queue.created', $event->broadcastAs());
        self::assertSame('request-1', $event->broadcastWith()['correlation_id']);
    }
}
