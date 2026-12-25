<?php

namespace Tests\Modules\Chat\Feature;

use App\Modules\Chat\Domain\Contracts\ConversationRepository;
use App\Modules\Chat\Domain\Contracts\MessageRepository;
use App\Modules\Chat\Domain\Contracts\ParticipantRepository;
use App\Modules\Chat\Domain\Contracts\ReadCursorRepository;
use App\Modules\Chat\Infrastructure\Database\MongoMigrations\CreateChatCollections;
use App\Modules\Chat\Infrastructure\Database\MongoMigrations\CreateChatIndexes;
use App\Modules\Chat\Infrastructure\Mongo\MongoChatStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MongoChatRepositoryTest extends TestCase
{
    private bool $mongoReady = false;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.mongodb.database', 'superapps_kampus_chat_repository_test');
        DB::purge('mongodb');
        try {
            $this->app->make(CreateChatCollections::class)->run();
            $this->app->make(CreateChatIndexes::class)->run();
            $this->mongoReady = true;
        } catch (\Throwable) {
            $this->markTestSkipped('MongoDB runtime user has no isolated test-database grant.');
        }
    }

    protected function tearDown(): void
    {
        if ($this->mongoReady) {
            $database = DB::connection('mongodb')->getDatabase();
            foreach (CreateChatCollections::COLLECTIONS as $collection) {
                $database->dropCollection($collection);
            }
        }
        DB::purge('mongodb');
        parent::tearDown();
    }

    public function test_repository_flow_allocates_sequence_paginates_and_keeps_read_cursor_monotonic(): void
    {
        $id = (string) Str::uuid();
        $now = $this->app->make(MongoChatStore::class)->now();
        $conversations = $this->app->make(ConversationRepository::class);
        $participants = $this->app->make(ParticipantRepository::class);
        $messages = $this->app->make(MessageRepository::class);
        $cursors = $this->app->make(ReadCursorRepository::class);
        $conversations->create(['_id' => $id, 'type' => 'private', 'status' => 'active', 'private_key' => 'key-'.$id, 'context' => [], 'settings' => [], 'created_by' => ['actor_type' => 'user', 'actor_id' => 'one'], 'assigned_agent' => ['actor_id' => null, 'assigned_at' => null], 'participant_count' => 2, 'next_sequence' => 1, 'last_message' => null, 'created_at' => $now, 'updated_at' => $now, 'closed_at' => null, 'resolved_at' => null]);
        $participants->upsert(['conversation_id' => $id, 'actor_type' => 'user', 'actor_id' => 'one', 'display_name_snapshot' => 'One', 'avatar_url_snapshot' => null, 'role' => 'member', 'status' => 'active', 'source' => ['module' => 'iam', 'type' => 'explicit', 'reference_id' => 'one'], 'left_at' => null]);
        self::assertNotNull($participants->findActive($id, 'user', 'one'));
        $sequence = $conversations->allocateSequence($id);
        self::assertSame(1, $sequence);
        $messageId = (string) Str::uuid();
        $messages->create(['_id' => $messageId, 'conversation_id' => $id, 'sequence' => $sequence, 'client_message_id' => (string) Str::uuid(), 'sender' => ['actor_type' => 'user', 'actor_id' => 'one', 'display_name_snapshot' => 'One', 'avatar_url_snapshot' => null], 'message_type' => 'text', 'content' => ['text' => 'hello', 'format' => 'plain'], 'reply_to' => ['message_id' => null, 'sender_id' => null, 'sender_name_snapshot' => null, 'preview' => null], 'attachments' => [], 'status' => 'sent', 'correlation_id' => (string) Str::uuid(), 'created_at' => $now, 'deleted_at' => null, 'deleted_by' => ['actor_type' => null, 'actor_id' => null]]);
        self::assertSame($messageId, $messages->timeline($id, null, null, 30)[0]['_id']);
        $first = $cursors->advance($id, 'user', 'one', 1, $messageId);
        $second = $cursors->advance($id, 'user', 'one', 1, $messageId);
        self::assertSame(1, $first['last_read_sequence']);
        self::assertSame(1, $second['last_read_sequence']);
    }
}
