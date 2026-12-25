<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Application\Services\ChatAuthorizationService;
use App\Modules\Chat\Domain\Contracts\ConversationRepository;
use App\Modules\Chat\Domain\Contracts\ParticipantRepository;
use App\Modules\Chat\Domain\ValueObjects\ChatActor;
use PHPUnit\Framework\TestCase;

final class ChatAuthorizationServiceTest extends TestCase
{
    public function test_iam_identity_can_access_support_agent_attachment_as_same_user(): void
    {
        $conversations = $this->createMock(ConversationRepository::class);
        $conversations->method('find')->with('conversation-1')->willReturn([
            '_id' => 'conversation-1',
            'type' => 'support',
        ]);
        $participants = $this->createMock(ParticipantRepository::class);
        $participants->expects(self::exactly(2))
            ->method('findActive')
            ->willReturnMap([
                ['conversation-1', 'user', '42', null],
                ['conversation-1', 'support_agent', '42', ['role' => 'support_agent']],
            ]);

        $conversation = (new ChatAuthorizationService($conversations, $participants))
            ->identityParticipant('conversation-1', new ChatActor('user', '42', 'Operator'));

        self::assertSame('conversation-1', $conversation['_id']);
    }
}
