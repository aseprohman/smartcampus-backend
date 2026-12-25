<?php

namespace Tests\Feature\Modules\EOffice;

use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\EOffice\Infrastructure\Logging\EOfficeOperationalLogger;
use App\Modules\IAM\Application\Services\IamApiRequestLoggerService;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use App\Modules\Shared\Application\Services\DocumentSimilaritySearchService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch09Test extends IamFeatureTestCase
{
    private IamUsers $actor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false, 'filesystems.default' => 'local']);
        Storage::fake('local');
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
        $this->actor = $this->createUser();
        $this->actingAs($this->actor, 'api');
    }

    public function test_dashboard_and_document_actions_are_actor_scoped_and_server_derived(): void
    {
        $own = $this->document($this->actor, 'Actor dashboard draft');
        $other = $this->createUser();
        $hidden = $this->document($other, 'Other confidential draft', confidentiality: 'restricted');

        $this->actingAs($this->actor, 'api')->getJson('/api/eoffice/dashboard')->assertOk()
            ->assertJsonStructure(['data' => ['summary' => ['incoming_today', 'needs_action', 'needs_approval', 'pending_delivery', 'overdue_disposition'],
                'inbox', 'overdue_dispositions', 'recent_documents', 'delivery_summary']])
            ->assertJsonFragment(['subject' => 'Actor dashboard draft'])
            ->assertJsonMissing(['subject' => 'Other confidential draft']);
        $detail = $this->getJson("/api/eoffice/documents/{$own}")->assertOk();
        self::assertContains('edit', $detail->json('data.available_actions'));
        self::assertContains('submit', $detail->json('data.available_actions'));
        $this->getJson("/api/eoffice/documents/{$hidden}")->assertForbidden();
    }

    public function test_child_unit_scope_is_supported_without_granting_institution_scope(): void
    {
        $parent = $this->unit('Parent Unit');
        $child = $this->unit('Child Unit', $parent);
        $unitActor = $this->createUser();
        $this->mapActorToUnit($unitActor, $parent);
        $owner = $this->createUser();
        $document = $this->document($owner, 'Child unit document');
        DB::table('eoffice_documents')->where('id', $document)->update(['owner_unit_id' => $child]);

        $this->actingAs($unitActor, 'api')->getJson('/api/eoffice/dashboard?scope=unit')->assertOk()
            ->assertJsonMissing(['subject' => 'Child unit document']);
        $this->getJson('/api/eoffice/dashboard?scope=child_units')->assertOk()
            ->assertJsonFragment(['subject' => 'Child unit document']);
        $this->getJson('/api/eoffice/dashboard?scope=institution')->assertOk()
            ->assertJsonMissing(['subject' => 'Child unit document']);
        $system = $this->createUser(['is_system' => true]);
        $this->actingAs($system, 'api')->getJson('/api/eoffice/dashboard?scope=institution')->assertOk()
            ->assertJsonFragment(['subject' => 'Child unit document']);
    }

    public function test_delivery_monitoring_and_archive_search_are_scoped_and_hide_internal_payloads(): void
    {
        $document = $this->document($this->actor, 'Quarterly delivery', withRecipient: true);
        $recipientId = (int) DB::table('eoffice_document_recipients')->where('document_id', $document)->value('id');
        $deliveryId = (string) Str::uuid();
        DB::table('eoffice_delivery_outbox')->insert([
            'id' => $deliveryId, 'document_id' => $document, 'recipient_id' => $recipientId,
            'destination' => 'recipient@example.test', 'subject_snapshot' => 'Quarterly delivery',
            'body_text_snapshot' => 'private body', 'provider_message_id' => 'provider-raw-id',
            'status' => 'queued', 'attempts' => 0, 'max_attempts' => 5, 'idempotency_key' => (string) Str::uuid(),
            'created_by' => $this->actor->id, 'created_at' => now(),
        ]);
        $classification = (int) DB::table('eoffice_archive_classifications')->insertGetId([
            'code' => 'b9-'.Str::lower(Str::random(6)), 'name' => 'Batch 09 Archive', 'sort_order' => 1,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('eoffice_document_archives')->insert([
            'id' => (string) Str::uuid(), 'document_id' => $document, 'archive_classification_id' => $classification,
            'archive_code' => 'ARC-QUARTERLY', 'archive_status' => 'active', 'archived_by' => $this->actor->id,
            'archived_at' => now(), 'created_at' => now(),
        ]);

        $this->getJson('/api/eoffice/deliveries?search=quarterly')->assertOk()
            ->assertJsonFragment(['id' => $deliveryId, 'destination' => 'recipient@example.test'])
            ->assertJsonMissingPath('data.0.body_text_snapshot')->assertJsonMissingPath('data.0.provider_message_id');
        $this->getJson("/api/eoffice/deliveries/{$deliveryId}")->assertOk()
            ->assertJsonMissingPath('data.body_html_snapshot')->assertJsonMissingPath('data.last_error_message');
        $this->getJson('/api/eoffice/archive?search=quarterly')->assertOk()
            ->assertJsonFragment(['archive_code' => 'ARC-QUARTERLY', 'subject' => 'Quarterly delivery']);
    }

    public function test_keyword_and_reused_semantic_search_filter_before_returning_restricted_results(): void
    {
        [$allowedDocument, $allowedFile] = $this->documentWithFile($this->actor, 'Meteorology policy visible');
        $other = $this->createUser();
        [$restrictedDocument, $restrictedFile] = $this->documentWithFile($other, 'Meteorology secret restricted', 'restricted');
        app()->instance(DocumentSimilaritySearchService::class, new Batch09FakeSimilaritySearch([
            ['id_file' => $restrictedFile, 'final_score' => .99, 'page_number' => 1, 'content_snippet' => 'secret'],
            ['id_file' => $allowedFile, 'final_score' => .91, 'page_number' => 2, 'content_snippet' => 'visible'],
        ]));

        $this->actingAs($this->actor, 'api')->getJson('/api/eoffice/search?q=meteorology&mode=keyword')->assertOk()
            ->assertJsonFragment(['document_id' => $allowedDocument])->assertJsonMissing(['document_id' => $restrictedDocument]);
        $this->getJson('/api/eoffice/search?q=meteorology&mode=semantic')->assertOk()
            ->assertJsonFragment(['document_id' => $allowedDocument, 'match_type' => 'semantic'])
            ->assertJsonMissing(['document_id' => $restrictedDocument])
            ->assertJsonMissingPath('data.items.0.filename')->assertJsonMissingPath('data.items.0.mongo_object_id');
    }

    public function test_eoffice_mongo_event_contract_promotes_module_entity_and_correlation_id(): void
    {
        app(EOfficeOperationalLogger::class)->integration('eoffice.contract.test', 'success', 'document', 'doc-1', ['safe' => true], 'corr-b9');
        $event = $this->latestMongoDocumentByKey('integration_events', ['action' => 'eoffice.contract.test']);
        self::assertNotNull($event);
        self::assertSame('eoffice', data_get($event, 'module'));
        self::assertSame('corr-b9', data_get($event, 'correlation_id'));
        self::assertSame('document', data_get($event, 'entity.type'));
        self::assertSame('doc-1', data_get($event, 'entity.id'));
        self::assertNotNull(data_get($event, 'timestamp'));
        self::assertNotNull(data_get($event, 'created_at'));

        app(IamApiRequestLoggerService::class)->log([
            'correlation_id' => 'corr-api-b9',
            'route_name' => 'eoffice.dashboard.index',
            'path' => '/api/eoffice/dashboard',
            'method' => 'GET',
            'status_code' => 200,
            'actor_id' => (string) $this->actor->id,
            'actor_type' => 'user',
        ]);
        $request = $this->latestMongoDocumentByKey('api_request_logs', ['correlation_id' => 'corr-api-b9']);
        self::assertSame('eoffice', data_get($request, 'module'));
        self::assertSame('corr-api-b9', data_get($request, 'event_id'));
        self::assertSame('api_request', data_get($request, 'event'));
        self::assertSame((string) $this->actor->id, data_get($request, 'actor.id'));
        self::assertSame('api_route', data_get($request, 'entity.type'));
        self::assertNotNull(data_get($request, 'timestamp'));
    }

    private function document(IamUsers $actor, string $subject, string $confidentiality = 'internal', bool $withRecipient = false): string
    {
        $typeId = (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'b9-type-'.Str::lower(Str::random(8)), 'name' => 'Batch 09', 'direction' => 'internal',
            'requires_number' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $payload = ['document_type_id' => $typeId, 'direction' => 'internal', 'subject' => $subject, 'confidentiality' => $confidentiality];
        if ($withRecipient) {
            $payload['recipients'] = [['type' => 'external', 'name' => 'Recipient', 'email' => 'recipient@example.test']];
        }

        return (string) $this->actingAs($actor, 'api')->postJson('/api/eoffice/documents', $payload)->assertCreated()->json('data.id');
    }

    /** @return array{string,int} */
    private function documentWithFile(IamUsers $actor, string $subject, string $confidentiality = 'internal'): array
    {
        $this->actingAs($actor, 'api');
        $fileId = (int) $this->post('/api/eoffice/documents/files', [
            'file' => UploadedFile::fake()->create('search.pdf', 3, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.file_id');
        $typeId = (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'search-'.Str::lower(Str::random(8)), 'name' => 'Search', 'direction' => 'internal',
            'requires_number' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $document = (string) $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $typeId, 'direction' => 'internal', 'subject' => $subject,
            'confidentiality' => $confidentiality, 'attachments' => [['file_id' => $fileId, 'file_role' => 'attachment']],
        ])->assertCreated()->json('data.id');

        return [$document, $fileId];
    }

    private function unit(string $name, ?int $parent = null): int
    {
        return (int) DB::table('m_unit_kerja')->insertGetId([
            'kode' => 'B9-'.Str::upper(Str::random(6)), 'unit_kerja' => $name, 'id_parent' => $parent,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function mapActorToUnit(IamUsers $actor, int $unitId): void
    {
        $biodata = (int) DB::table('hr_biodata')->insertGetId(['nama_lengkap' => 'Batch 09 Actor', 'created_at' => now(), 'updated_at' => now()]);
        $staff = (int) DB::table('dosen_staff')->insertGetId(['nip' => 'B9'.Str::random(8), 'is_dosen' => false,
            'id_unit_kerja' => $unitId, 'id_hr_biodata' => $biodata, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('iam_users_mapping')->insert(['id_iam_users' => $actor->id, 'id_dosen_staff' => $staff,
            'created_at' => now(), 'updated_at' => now()]);
    }
}

final class Batch09FakeSimilaritySearch extends DocumentSimilaritySearchService
{
    /** @param list<array<string,mixed>> $matches */
    public function __construct(private readonly array $matches)
    {
        parent::__construct();
    }

    public function search(string $text, ?int $limit = null): array
    {
        return ['text' => $text, 'query_vector' => '[]', 'limit' => $limit ?? 10,
            'candidate_count' => count($this->matches), 'matches' => $this->matches];
    }
}
