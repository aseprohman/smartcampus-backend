<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Infrastructure\Redis\ChatRedisKeyFactory;
use PHPUnit\Framework\TestCase;

final class ChatRedisKeyFactoryTest extends TestCase
{
    public function test_all_keys_use_fixed_namespace_without_environment_segment(): void
    {
        $keys = new ChatRedisKeyFactory;
        $values = [
            $keys->idempotency('conversation', 'client'), $keys->typing('conversation', 'user', 'actor'),
            $keys->presence('conversation'), $keys->messageRateLimit('user', 'actor'), $keys->uploadRateLimit('user', 'actor'),
            $keys->sequenceLock('conversation'), $keys->supportAcceptLock('conversation'), $keys->unread('user', 'actor', 'conversation'),
            $keys->pendingAttachment('attachment'),
            $keys->conversationChannel('conversation'), $keys->supportChannel('session'),
        ];
        foreach ($values as $value) {
            self::assertStringStartsWith('superapps:chat:', $value);
            self::assertStringNotContainsString('{env}', $value);
        }
        self::assertSame('superapps:chat:idempotency:conversation:client', $values[0]);
    }
}
