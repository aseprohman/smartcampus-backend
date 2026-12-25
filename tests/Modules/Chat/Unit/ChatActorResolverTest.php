<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Application\Services\ChatActorResolver;
use App\Modules\Chat\Domain\Contracts\ParticipantRepository;
use Illuminate\Contracts\Auth\Authenticatable;
use PHPUnit\Framework\TestCase;
use App\Modules\IAM\Application\Services\IamUserIdentityResolver;

final class ChatActorResolverTest extends TestCase
{
    public function test_it_resolves_an_accepted_operator_as_support_agent(): void
    {
        $participants = $this->createMock(ParticipantRepository::class);
        $participants->expects(self::exactly(2))
            ->method('findActive')
            ->willReturnMap([
                ['conversation-1', 'user', '42', null],
                ['conversation-1', 'support_agent', '42', ['role' => 'support_agent']],
            ]);
        $user = $this->user();

        $actor = (new ChatActorResolver($participants, new IamUserIdentityResolver))->forConversation($user, 'conversation-1');

        self::assertSame('support_agent', $actor->type);
        self::assertSame('42', $actor->id);
        self::assertSame('Operator PMB', $actor->displayName);
    }

    public function test_it_keeps_a_regular_conversation_participant_as_user(): void
    {
        $participants = $this->createMock(ParticipantRepository::class);
        $participants->expects(self::once())
            ->method('findActive')
            ->with('conversation-1', 'user', '42')
            ->willReturn(['role' => 'member']);
        $user = $this->user();

        $actor = (new ChatActorResolver($participants, new IamUserIdentityResolver))->forConversation($user, 'conversation-1');

        self::assertSame('user', $actor->type);
    }

    private function user(): Authenticatable
    {
        return new class implements Authenticatable
        {
            public mixed $profile = null;

            public string $name = 'Operator PMB';

            public function getAuthIdentifierName(): string
            {
                return 'id';
            }

            public function getAuthIdentifier(): int
            {
                return 42;
            }

            public function getAuthPasswordName(): string
            {
                return 'password';
            }

            public function getAuthPassword(): string
            {
                return '';
            }

            public function getRememberToken(): string
            {
                return '';
            }

            public function setRememberToken($value): void {}

            public function getRememberTokenName(): string
            {
                return 'remember_token';
            }
        };
    }
}
