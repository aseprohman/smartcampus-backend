<?php

namespace Tests\Feature\Modules\EOffice;

use App\Core\Application\Exceptions\ConflictException;
use App\Modules\EOffice\Application\Services\Signature\DocumentSignatureService;
use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\EOffice\Infrastructure\Eloquent\Document\EofficeDocumentVersions;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch06Test extends IamFeatureTestCase
{
    private IamUsers $actor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
        $this->actor = $this->createUser();
        $this->actingAs($this->actor, 'api');
    }

    public function test_archive_lifecycle_snapshots_retention_and_never_physically_deletes_document_files(): void
    {
        [$documentId, $versionId, $classificationId, $policyId] = $this->finalDocument();
        $archived = $this->postJson("/api/eoffice/documents/{$documentId}/archive", [
            'archive_classification_id' => $classificationId, 'retention_policy_id' => $policyId,
            'storage_location_code' => 'RACK-A',
        ])->assertOk()->assertJsonPath('data.archive_status', 'active')
            ->assertJsonPath('data.final_action_snapshot', 'destroy');
        self::assertNotNull($archived->json('data.inactive_at'));
        self::assertNotNull($archived->json('data.review_at'));
        $this->getJson('/api/eoffice/archive')->assertOk();
        $this->getJson("/api/eoffice/archive/{$documentId}")->assertOk();
        $this->postJson("/api/eoffice/archive/{$documentId}/inactive")->assertOk()->assertJsonPath('data.archive_status', 'inactive');
        $this->postJson("/api/eoffice/archive/{$documentId}/review")->assertOk()->assertJsonPath('data.archive_status', 'review');
        $this->postJson("/api/eoffice/archive/{$documentId}/destroy", ['notes' => 'Retention approved'])
            ->assertOk()->assertJsonPath('data.archive_status', 'destroyed');
        $this->assertDatabaseHas('eoffice_document_versions', ['id' => $versionId, 'document_id' => $documentId]);
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'document.archived']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'archive.destroy']));
    }

    public function test_signature_request_uses_final_immutable_version_and_separates_provider_mode(): void
    {
        [$documentId, $versionId] = $this->finalDocument();
        $request = $this->postJson("/api/eoffice/documents/{$documentId}/signature-requests", [
            'signer_user_id' => $this->actor->id, 'signer_name_snapshot' => 'Dr. Signer',
            'signer_position_snapshot' => 'Rector', 'signature_mode' => 'visual',
        ])->assertCreated()->assertJsonPath('data.document_version_id', $versionId)
            ->assertJsonPath('data.signature_mode', 'visual')->assertJsonMissingPath('data.provider_payload');
        $requestId = (string) $request->json('data.id');
        $this->getJson("/api/eoffice/documents/{$documentId}/signature-requests")->assertOk();
        $this->postJson("/api/eoffice/signature-requests/{$requestId}/cancel", ['reason' => 'Signer changed'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson("/api/eoffice/documents/{$documentId}/signature-requests", [
            'signer_name_snapshot' => 'Digital Signer', 'signature_mode' => 'digital_provider',
        ])->assertUnprocessable();
        $this->postJson("/api/eoffice/documents/{$documentId}/signature-requests", [
            'signer_name_snapshot' => 'Digital Signer', 'signature_mode' => 'digital_provider', 'provider' => 'not-configured',
        ])->assertUnprocessable();

        $version = EofficeDocumentVersions::query()->findOrFail($versionId);
        $this->expectException(ConflictException::class);
        $version->content_snapshot = ['changed' => true];
        $version->save();
    }

    public function test_public_verification_hashes_token_checks_checksum_and_does_not_leak_internal_data(): void
    {
        [$documentId, $versionId] = $this->finalDocument();
        $service = app(DocumentSignatureService::class);
        $request = $service->request($documentId, [
            'signer_user_id' => $this->actor->id, 'signer_name_snapshot' => 'Public Signer',
            'signer_position_snapshot' => 'Director', 'signature_mode' => 'visual',
        ], $this->actor);
        $checksum = hash('sha256', 'immutable-payload');
        DB::table('eoffice_document_versions')->where('id', $versionId)->update(['checksum_sha256' => $checksum]);
        $service->recordSigned((string) $request->id, null, null, $checksum);
        $issued = $service->issueVerification($documentId, $this->actor);
        $token = $issued['token'];
        self::assertSame(64, strlen($token));
        self::assertSame(hash('sha256', $token), trim((string) DB::table('eoffice_public_verifications')->where('id', $issued['verification']->id)->value('token_hash')));
        self::assertSame(0, DB::table('eoffice_public_verifications')->where('token_hash', $token)->count());

        $this->getJson("/api/public/eoffice/verify/{$token}")->assertOk()
            ->assertJsonPath('data.valid', true)->assertJsonPath('data.checksum_result', 'valid')
            ->assertJsonPath('data.signer_snapshot.name', 'Public Signer')
            ->assertJsonMissingPath('data.token_hash')->assertJsonMissingPath('data.provider_payload')
            ->assertJsonMissingPath('data.file_id')->assertJsonMissingPath('data.storage_key');
    }

    public function test_public_verification_rejects_revoked_expired_and_unknown_tokens_with_safe_shape(): void
    {
        [$documentId] = $this->finalDocument();
        $service = app(DocumentSignatureService::class);
        $revoked = $service->issueVerification($documentId, $this->actor);
        DB::table('eoffice_public_verifications')->where('id', $revoked['verification']->id)
            ->update(['status' => 'revoked', 'revoked_at' => now(), 'revoked_by' => $this->actor->id]);
        $this->getJson('/api/public/eoffice/verify/'.$revoked['token'])->assertOk()
            ->assertJsonPath('data.valid', false)->assertJsonPath('data.verification_status', 'revoked_or_unknown')
            ->assertJsonPath('data.subject', null);
        $expired = $service->issueVerification($documentId, $this->actor, now()->subMinute());
        $this->getJson('/api/public/eoffice/verify/'.$expired['token'])->assertOk()
            ->assertJsonPath('data.valid', false)->assertJsonPath('data.verification_status', 'expired');
        $this->getJson('/api/public/eoffice/verify/'.Str::random(64))->assertOk()
            ->assertJsonPath('data.valid', false)->assertJsonPath('data.subject', null);
    }

    /** @return array{string,string,int,int} */
    private function finalDocument(): array
    {
        $classificationId = (int) DB::table('eoffice_archive_classifications')->insertGetId([
            'code' => 'arc-'.Str::lower(Str::random(8)), 'name' => 'Official Records', 'sort_order' => 1,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $typeId = (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'type-'.Str::lower(Str::random(8)), 'name' => 'Signed Letter', 'direction' => 'outgoing',
            'requires_number' => false, 'default_archive_classification_id' => $classificationId,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $policyId = (int) DB::table('eoffice_retention_policies')->insertGetId([
            'code' => 'ret-'.Str::lower(Str::random(8)), 'name' => 'Retention',
            'archive_classification_id' => $classificationId, 'document_type_id' => $typeId,
            'active_years' => 2, 'inactive_years' => 3, 'final_action' => 'destroy',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $response = $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $typeId, 'direction' => 'outgoing', 'subject' => 'Final document '.Str::random(5),
            'document_date' => '2026-08-14', 'sender' => ['type' => 'external', 'name' => 'Institution', 'institution' => 'Smart Kampus'],
        ])->assertCreated();
        $documentId = (string) $response->json('data.id');
        $versionId = (string) DB::table('eoffice_document_versions')->where('document_id', $documentId)->value('id');
        DB::table('eoffice_document_versions')->where('id', $versionId)->update(['is_final' => true]);
        DB::table('eoffice_documents')->where('id', $documentId)->update([
            'status' => 'approved', 'archive_classification_id' => $classificationId,
            'document_number' => 'DOC/'.Str::upper(Str::random(8)),
        ]);

        return [$documentId, $versionId, $classificationId, $policyId];
    }
}
