<?php

namespace Tests\Modules\Chat\Feature;

use App\Modules\Chat\Infrastructure\Redis\ChatRedisKeyFactory;
use App\Modules\Chat\Infrastructure\Redis\RedisChatRuntimeStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

final class RedisChatRuntimeStoreTest extends TestCase
{
    public function test_typing_state_is_temporary_and_explicitly_removable(): void
    {
        $id = (string) Str::uuid();
        $keys = $this->app->make(ChatRedisKeyFactory::class);
        $runtime = $this->app->make(RedisChatRuntimeStore::class);
        $runtime->setTyping($id, 'user', 'actor', true);
        self::assertTrue((bool) Cache::store('chat')->get($keys->typing($id, 'user', 'actor')));
        $runtime->setTyping($id, 'user', 'actor', false);
        self::assertNull(Cache::store('chat')->get($keys->typing($id, 'user', 'actor')));
    }

    public function test_sequence_lock_executes_and_pending_attachment_round_trips(): void
    {
        $id = (string) Str::uuid();
        $runtime = $this->app->make(RedisChatRuntimeStore::class);
        self::assertSame('locked', $runtime->withSequenceLock($id, fn () => 'locked'));
        $runtime->putPendingAttachment($id, ['actor_key' => 'user:1', 'snapshot' => ['attachment_id' => $id]]);
        self::assertSame($id, $runtime->pendingAttachment($id)['snapshot']['attachment_id']);
        $runtime->forgetPendingAttachment($id);
        self::assertNull($runtime->pendingAttachment($id));
    }

    public function test_chat_store_uses_exact_namespace_on_the_configured_connection(): void
    {
        $conversationId = (string) Str::uuid();
        $keys = $this->app->make(ChatRedisKeyFactory::class);
        $runtime = $this->app->make(RedisChatRuntimeStore::class);
        $key = $keys->unread('user', 'actor', $conversationId);

        self::assertSame('', Cache::store('chat')->getStore()->getPrefix());

        $runtime->initializeUnread('user', 'actor', $conversationId);
        self::assertSame(0, $runtime->unread('user', 'actor', $conversationId));
        self::assertSame(1, Redis::connection((string) config('chat.redis_connection'))->exists($key));
        self::assertSame(1, $runtime->incrementUnread('user', 'actor', $conversationId));
        self::assertSame(2, $runtime->incrementUnread('user', 'actor', $conversationId));
        self::assertSame(2, $runtime->unread('user', 'actor', $conversationId));

        Cache::store('chat')->forget($key);
    }
}
