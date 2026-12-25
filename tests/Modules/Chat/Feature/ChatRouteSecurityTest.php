<?php

namespace Tests\Modules\Chat\Feature;

use App\Modules\Chat\Infrastructure\Mongo\Models\ChatConversation;
use App\Modules\Chat\Infrastructure\Mongo\Models\ChatParticipant;
use App\Modules\Chat\Infrastructure\Mongo\Models\ChatSupportSession;
use App\Modules\Chat\Infrastructure\Mongo\MongoChatStore;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ChatRouteSecurityTest extends TestCase
{
    public function test_protected_chat_route_requires_authentication(): void
    {
        $this->getJson('/api/chat/conversations/00000000-0000-0000-0000-000000000000')->assertUnauthorized();
    }

    public function test_protected_attachment_route_still_requires_authentication(): void
    {
        $this->post('/api/chat/attachments')->assertUnauthorized();
        $this->get('/api/chat/attachments/00000000-0000-0000-0000-000000000000/download')->assertUnauthorized();
    }

    public function test_public_support_creation_validates_payload(): void
    {
        $this->postJson('/api/chat/public/support-sessions', [])->assertUnprocessable()->assertJsonPath('success', false)->assertJsonValidationErrors(['display_name', 'subject']);
    }

    public function test_public_support_session_requires_token_before_repository_access(): void
    {
        $this->getJson('/api/chat/public/support-sessions/00000000-0000-0000-0000-000000000000/conversation')->assertForbidden()->assertJsonPath('code', 'CHAT_SUPPORT_SESSION_INVALID');
    }

    public function test_public_support_end_requires_session_token(): void
    {
        $this->postJson('/api/chat/public/support-sessions/00000000-0000-0000-0000-000000000000/end')
            ->assertForbidden()
            ->assertJsonPath('code', 'CHAT_SUPPORT_SESSION_INVALID');
    }

    public function test_public_support_session_happy_path_persists_only_token_hash(): void
    {
        config()->set('database.connections.mongodb.database', 'superapps_kampus_chat_test');
        DB::purge('mongodb');
        try {
            DB::connection('mongodb')->getDatabase()->listCollections();
        } catch (\Throwable) {
            $this->markTestSkipped('MongoDB runtime user has no isolated test-database grant.');
        }

        $response = $this->postJson('/api/chat/public/support-sessions', [
            'display_name' => 'Chat Integration Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'Chat integration test',
        ])->assertCreated()->assertJsonPath('success', true);

        $sessionId = (string) $response->json('data.support_session_id');
        $conversationId = (string) $response->json('data.conversation_id');
        $rawToken = (string) $response->json('data.public_token');
        $mongo = $this->app->make(MongoChatStore::class);

        try {
            $session = $mongo->document($mongo->collection(ChatSupportSession::COLLECTION)->findOne(['_id' => $sessionId]));
            self::assertNotNull($session);
            self::assertSame(hash('sha256', $rawToken), $session['public_token_hash']);
            self::assertNotSame($rawToken, $session['public_token_hash']);

            $this->withHeader('X-Chat-Support-Token', $rawToken)
                ->getJson("/api/chat/public/support-sessions/{$sessionId}/conversation")
                ->assertOk()
                ->assertJsonPath('data._id', $conversationId);
        } finally {
            $mongo->collection(ChatSupportSession::COLLECTION)->deleteOne(['_id' => $sessionId]);
            $mongo->collection(ChatParticipant::COLLECTION)->deleteMany(['conversation_id' => $conversationId]);
            $mongo->collection(ChatConversation::COLLECTION)->deleteOne(['_id' => $conversationId]);
        }
    }
}
