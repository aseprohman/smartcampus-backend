<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Domain\ValueObjects\PrivateConversationKey;
use PHPUnit\Framework\TestCase;

final class PrivateConversationKeyTest extends TestCase
{
    public function test_key_is_independent_of_actor_order_and_context_isolated(): void
    {
        $context = ['workspace' => 'lecturer', 'module' => 'akademik', 'entity_type' => 'consultation', 'entity_id' => 42];
        self::assertSame(PrivateConversationKey::make('b', 'a', $context), PrivateConversationKey::make('a', 'b', $context));
        self::assertNotSame(PrivateConversationKey::make('a', 'b', $context), PrivateConversationKey::make('a', 'b', [...$context, 'entity_id' => 43]));
    }
}
