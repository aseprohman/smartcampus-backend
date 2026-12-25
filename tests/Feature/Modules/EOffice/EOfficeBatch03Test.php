<?php

namespace Tests\Feature\Modules\EOffice;

use App\Core\Application\Exceptions\ConflictException;
use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\EOffice\Infrastructure\Eloquent\Document\EofficeDocumentVersions;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch03Test extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        Storage::fake((string) config('filesystems.default'));
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
        $this->actingAs($this->createUser(), 'api');
    }

    public function test_document_routes_are_protected_by_semantic_permissions(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(static fn ($route): bool => str_starts_with((string) $route->getName(), 'eoffice.documents.')
                && str_contains((string) $route->getActionName(), 'Controllers\\Document\\DocumentsController@'));
        self::assertCount(8, $routes);
        foreach ($routes as $route) {
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('iam.active', $route->gatherMiddleware());
            self::assertNotEmpty(array_filter($route->gatherMiddleware(),
                static fn (string $middleware): bool => str_starts_with($middleware, 'permission:eoffice.document.')));
        }
    }

    public function test_incoming_outgoing_internal_drafts_snapshot_recipients_and_reject_system_spoofing(): void
    {
        foreach (['incoming', 'outgoing', 'internal'] as $direction) {
            $typeId = $this->documentType($direction);
            $payload = ['document_type_id' => $typeId, 'direction' => $direction,
                'subject' => Str::headline($direction).' draft'];
            if ($direction === 'incoming') {
                $payload['sender'] = ['type' => 'external', 'name' => 'External Sender',
                    'email' => 'sender@example.test', 'institution' => 'External Org'];
            } else {
                $payload['recipients'] = [['type' => 'external', 'name' => 'Recipient One',
                    'email' => 'recipient@example.test']];
            }
            $response = $this->postJson('/api/eoffice/documents', $payload)
                ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.direction', $direction);
            $id = (string) $response->json('data.id');
            self::assertSame(1, DB::table('eoffice_document_versions')->where('document_id', $id)->count());
            if ($direction !== 'incoming') {
                $this->assertDatabaseHas('eoffice_document_recipients', [
                    'document_id' => $id, 'name_snapshot' => 'Recipient One', 'email_snapshot' => 'recipient@example.test',
                ]);
            }
        }

        $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $this->documentType('incoming'), 'direction' => 'incoming', 'subject' => 'Spoof',
            'status' => 'sent', 'created_by' => 999999, 'registration_number' => 'SPOOF',
            'sender_name_snapshot' => 'Spoofed Snapshot',
        ])->assertUnprocessable();
    }

    public function test_update_creates_immutable_history_and_registers_incoming(): void
    {
        $created = $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $this->documentType('incoming'), 'direction' => 'incoming',
            'subject' => 'Incoming', 'sender' => ['type' => 'external', 'name' => 'Sender'],
        ])->assertCreated();
        $id = (string) $created->json('data.id');
        $this->putJson("/api/eoffice/documents/{$id}", ['subject' => 'Incoming updated'])
            ->assertOk()->assertJsonPath('data.current_version.revision', 2);
        self::assertSame(2, DB::table('eoffice_document_versions')->where('document_id', $id)->count());

        $version = EofficeDocumentVersions::query()->where('document_id', $id)->firstOrFail();
        $version->render_status = 'completed';
        try {
            $version->saveOrFail();
            self::fail('Historical document version mutation must fail.');
        } catch (ConflictException) {
            self::assertTrue(true);
        }

        $this->postJson("/api/eoffice/documents/{$id}/register")
            ->assertOk()->assertJsonPath('data.status', 'registered');
        self::assertNotNull(DB::table('eoffice_documents')->where('id', $id)->value('registration_number'));
        $this->putJson("/api/eoffice/documents/{$id}", ['subject' => 'Forbidden lifecycle update'])->assertForbidden();
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.updated']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.registered']));
    }

    public function test_reply_maps_incoming_sender_and_never_queues_delivery(): void
    {
        $this->documentType('outgoing');
        $incoming = $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $this->documentType('incoming'), 'direction' => 'incoming', 'subject' => 'Question',
            'sender' => ['type' => 'external', 'name' => 'Questioner', 'email' => 'questioner@example.test'],
        ])->assertCreated();
        $incomingId = (string) $incoming->json('data.id');
        $reply = $this->postJson("/api/eoffice/documents/{$incomingId}/create-reply", ['subject' => 'Re: Question'])
            ->assertCreated()->assertJsonPath('data.direction', 'outgoing')
            ->assertJsonPath('data.reply_to_document_id', $incomingId)
            ->assertJsonPath('data.recipients.0.name', 'Questioner');
        $replyId = (string) $reply->json('data.id');
        self::assertSame(0, DB::table('eoffice_delivery_outbox')->where('document_id', $replyId)->count());
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.reply_created']));
    }

    public function test_file_owner_authorization_safe_detail_and_cross_unit_scope(): void
    {
        $actor = auth('api')->user();
        $fileId = (int) $this->post('/api/eoffice/documents/files', [
            'file' => UploadedFile::fake()->create('letter.pdf', 20, 'application/pdf'),
            'description' => 'Letter',
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.file_id');
        $typeId = $this->documentType('outgoing');
        $created = $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $typeId, 'direction' => 'outgoing', 'subject' => 'With attachment',
            'recipients' => [['type' => 'external', 'name' => 'Recipient']],
            'attachments' => [['file_id' => $fileId, 'file_role' => 'attachment']],
        ])->assertCreated();
        $id = (string) $created->json('data.id');
        $detail = $this->getJson("/api/eoffice/documents/{$id}")->assertOk();
        $encoded = json_encode($detail->json(), JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('file_src', $encoded);
        self::assertStringNotContainsString('full_path', $encoded);
        self::assertStringNotContainsString('eoffice_upload:', $encoded);

        $foreignFile = DB::table('file')->insertGetId([
            'file_src' => 'foreign.pdf', 'file_size' => 1, 'file_type' => 'application/pdf',
            'description' => 'eoffice_upload:999999:foreign',
            'id_file_category' => DB::table('file_category')->where('category', 'eoffice_attachment')->value('id'),
            'doc_id' => (string) Str::uuid(), 'need_parse' => false, 'is_s3_storeage' => false,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $typeId, 'direction' => 'outgoing', 'subject' => 'Unauthorized file',
            'attachments' => [['file_id' => $foreignFile]],
        ])->assertForbidden();

        $unitId = (int) DB::table('m_unit_kerja')->insertGetId([
            'kode' => 'UNIT-'.Str::upper(Str::random(5)), 'unit_kerja' => 'Scoped Unit', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('eoffice_documents')->where('id', $id)->update(['owner_unit_id' => $unitId]);
        $other = $this->createUser();
        $this->actingAs($other, 'api')->getJson("/api/eoffice/documents/{$id}")->assertForbidden();
        self::assertNotSame((int) $actor->id, (int) $other->id);
    }

    private function documentType(string $direction): int
    {
        return (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'doc-'.Str::lower(Str::random(10)), 'name' => Str::headline($direction).' Document',
            'direction' => $direction, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
