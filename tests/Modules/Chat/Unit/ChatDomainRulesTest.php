<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Domain\Exceptions\ChatException;
use App\Modules\Chat\Domain\Services\ChatLifecycleRules;
use App\Modules\Chat\Domain\Services\ChatMessageTypeResolver;
use App\Modules\Chat\Domain\Services\SupportToken;
use App\Modules\Chat\Domain\ValueObjects\ChatContext;
use PHPUnit\Framework\TestCase;

final class ChatDomainRulesTest extends TestCase
{
    public function test_context_normalizes_ids_and_drops_unapproved_fields(): void
    {
        $context = ChatContext::normalize(['workspace' => 'lms', 'entity_id' => 42, 'class_id' => 7, 'secret' => 'ignored']);
        self::assertSame('42', $context['entity_id']);
        self::assertSame('7', $context['class_id']);
        self::assertArrayNotHasKey('secret', $context);
        self::assertNull($context['meeting_id']);
    }

    public function test_lifecycle_rules_cover_forum_and_support(): void
    {
        self::assertSame([['draft'], 'active'], ChatLifecycleRules::transition('activate'));
        self::assertSame([['assigned', 'active'], 'resolved'], ChatLifecycleRules::transition('support_resolve'));
        self::assertSame([['resolved'], 'active'], ChatLifecycleRules::transition('support_reopen'));
        self::assertSame([['active'], 'closed'], ChatLifecycleRules::transition('private_close'));
        self::assertSame([['closed'], 'active'], ChatLifecycleRules::transition('private_reopen'));
        self::assertSame([['waiting', 'assigned', 'active', 'resolved'], 'closed'], ChatLifecycleRules::transition('public_close'));
    }

    public function test_invalid_lifecycle_operation_is_rejected(): void
    {
        $this->expectException(ChatException::class);
        ChatLifecycleRules::transition('edit_message');
    }

    public function test_message_type_is_derived_from_content(): void
    {
        self::assertSame('text', ChatMessageTypeResolver::resolve('hello', []));
        self::assertSame('image', ChatMessageTypeResolver::resolve('', [['kind' => 'image']]));
        self::assertSame('file', ChatMessageTypeResolver::resolve('', [['kind' => 'image'], ['kind' => 'file']]));
        self::assertSame('mixed', ChatMessageTypeResolver::resolve('caption', [['kind' => 'image']]));
    }

    public function test_support_token_is_high_entropy_and_hash_only_verifiable(): void
    {
        $token = SupportToken::generate();
        self::assertSame(80, strlen($token));
        self::assertSame(64, strlen(SupportToken::hash($token)));
        self::assertNotSame($token, SupportToken::hash($token));
    }
}
