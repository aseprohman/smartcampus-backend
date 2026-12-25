<?php

namespace Tests\Modules\Chat\Unit;

use App\Modules\Chat\Infrastructure\Database\MongoMigrations\CreateChatCollections;
use App\Modules\Chat\Infrastructure\Database\MongoMigrations\CreateChatIndexes;
use PHPUnit\Framework\TestCase;

final class ChatMongoIndexDefinitionTest extends TestCase
{
    public function test_only_five_approved_collections_are_declared(): void
    {
        self::assertSame(['chat_conversations', 'chat_participants', 'chat_messages', 'chat_read_cursors', 'chat_support_sessions'], CreateChatCollections::COLLECTIONS);
    }

    public function test_index_names_are_deterministic_and_unique(): void
    {
        $definitions = (new CreateChatIndexes)->definitions();
        $names = array_map(fn ($definition) => $definition[2]['name'], $definitions);
        self::assertCount(count(array_unique($names)), $names);
        self::assertContains('chat_messages_client_id_uq', $names);
        self::assertContains('chat_support_sessions_expiry_ttl', $names);
    }
}
