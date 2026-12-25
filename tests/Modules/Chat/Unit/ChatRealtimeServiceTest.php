<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Application\Services\ChatRealtimeService;
use App\Modules\Chat\Domain\Contracts\RealtimePublisher;
use PHPUnit\Framework\TestCase;

final class ChatRealtimeServiceTest extends TestCase
{
    public function test_support_conversation_is_broadcast_to_agent_and_public_channels(): void
    {
        $publisher = $this->createMock(RealtimePublisher::class);
        $publisher->expects(self::once())
            ->method('conversation')
            ->with('conversation-1', 'chat.message.created', ['message_id' => 'message-1'], 'request-1');
        $publisher->expects(self::once())
            ->method('support')
            ->with('session-1', 'chat.message.created', ['message_id' => 'message-1'], 'request-1');

        (new ChatRealtimeService($publisher))->conversation(
            $this->supportConversation(),
            'chat.message.created',
            ['message_id' => 'message-1'],
            'request-1',
        );
    }

    public function test_support_queue_event_contains_the_complete_conversation_projection(): void
    {
        $conversation = $this->supportConversation();
        $publisher = $this->createMock(RealtimePublisher::class);
        $publisher->expects(self::once())
            ->method('supportQueue')
            ->with('public', 'chat.support.queue.updated', ['conversation' => $conversation], 'request-1');

        (new ChatRealtimeService($publisher))->supportQueueUpdated($conversation, 'request-1');
    }

    private function supportConversation(): array
    {
        return [
            '_id' => 'conversation-1',
            'type' => 'support',
            'status' => 'waiting',
            'context' => [
                'workspace' => 'public',
                'entity_type' => 'support_session',
                'entity_id' => 'session-1',
            ],
        ];
    }
}
