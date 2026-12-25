<?php

namespace Tests\Feature\Modules\EOffice;

use App\Modules\EOffice\Application\Jobs\SendEofficeDocumentEmailJob;
use App\Modules\EOffice\Application\Services\Delivery\DeliveryOutboxService;
use App\Modules\EOffice\Application\Services\Delivery\OutboundMailProviderRegistry;
use App\Modules\EOffice\Application\Services\Delivery\QueueDocumentDeliveryService;
use App\Modules\EOffice\Domain\Contracts\Delivery\OutboundMailProviderInterface;
use App\Modules\EOffice\Domain\Contracts\Delivery\OutboundMailResult;
use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\EOffice\Infrastructure\Eloquent\Delivery\EofficeDeliveryOutbox;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch07Test extends IamFeatureTestCase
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

    public function test_email_template_lifecycle_is_draft_publish_retire_clone_and_published_is_immutable(): void
    {
        [$templateId, $versionId] = $this->emailTemplate(false);
        $this->putJson("/api/eoffice/settings/email-template-versions/{$versionId}", ['subject_template' => 'Updated {{document.subject}}'])
            ->assertOk()->assertJsonPath('data.status', 'draft');
        $this->postJson("/api/eoffice/settings/email-template-versions/{$versionId}/publish")
            ->assertOk()->assertJsonPath('data.status', 'published');
        $this->putJson("/api/eoffice/settings/email-template-versions/{$versionId}", ['subject_template' => 'Tampered'])
            ->assertStatus(409);
        $this->putJson("/api/eoffice/settings/email-templates/{$templateId}", ['name' => 'Tampered'])->assertStatus(409);
        $clone = $this->postJson("/api/eoffice/settings/email-template-versions/{$versionId}/clone")
            ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.version', 2);
        $this->postJson("/api/eoffice/settings/email-template-versions/{$versionId}/retire")
            ->assertOk()->assertJsonPath('data.status', 'retired');
        $this->putJson("/api/eoffice/settings/email-template-versions/{$versionId}", ['body_text' => 'No'])->assertStatus(409);
        self::assertSame(2, (int) $clone->json('data.version'));
    }

    public function test_publish_rejects_unknown_variable_and_send_creates_one_idempotent_outbox_per_to_cc_bcc_recipient(): void
    {
        [$templateId, $badVersion] = $this->emailTemplate(false, 'Unsafe {{runtime.php}}');
        $this->postJson("/api/eoffice/settings/email-template-versions/{$badVersion}/publish")->assertUnprocessable();
        [, $versionId] = $this->emailTemplate(true);
        [$documentId] = $this->deliverableDocument($templateId);
        Queue::fake();
        $first = $this->postJson("/api/eoffice/documents/{$documentId}/send", ['email_template_version_id' => $versionId])
            ->assertOk()->assertJsonCount(3, 'data');
        self::assertSame(['queued'], array_values(array_unique($first->json('data.*.status'))));
        self::assertSame(3, DB::table('eoffice_delivery_outbox')->where('document_id', $documentId)->count());
        self::assertSame(3, DB::table('eoffice_delivery_outbox_files')->whereIn('outbox_id', $first->json('data.*.id'))->count());
        $this->postJson("/api/eoffice/documents/{$documentId}/send", ['email_template_version_id' => $versionId])
            ->assertOk()->assertJsonCount(3, 'data');
        self::assertSame(3, DB::table('eoffice_delivery_outbox')->where('document_id', $documentId)->count());
        Queue::assertPushed(SendEofficeDocumentEmailJob::class, fn ($job) => $job->afterCommit === true);
    }

    public function test_job_claims_atomically_records_success_and_retries_without_logging_provider_secret(): void
    {
        [$templateId, $versionId] = $this->emailTemplate(true);
        [$documentId] = $this->deliverableDocument($templateId, 1);
        Queue::fake();
        $outboxId = (string) $this->postJson("/api/eoffice/documents/{$documentId}/send", ['email_template_version_id' => $versionId])
            ->assertOk()->json('data.0.id');
        $provider = new Batch07FakeOutboundProvider;
        app()->instance(OutboundMailProviderRegistry::class, new OutboundMailProviderRegistry([$provider]));
        app(DeliveryOutboxService::class)->process($outboxId);
        $this->assertDatabaseHas('eoffice_delivery_outbox', ['id' => $outboxId, 'status' => 'sent', 'attempts' => 1]);
        self::assertSame(1, $provider->calls);
        app(DeliveryOutboxService::class)->process($outboxId);
        self::assertSame(1, $provider->calls);

        [$failedDocument] = $this->deliverableDocument($templateId, 1);
        $failedId = (string) $this->postJson("/api/eoffice/documents/{$failedDocument}/send", ['email_template_version_id' => $versionId])
            ->assertOk()->json('data.0.id');
        $provider->fail = true;
        try {
            app(DeliveryOutboxService::class)->process($failedId);
            self::fail('Retryable provider failure must be rethrown.');
        } catch (RuntimeException $exception) {
            self::assertSame('Outbound provider delivery failed.', $exception->getMessage());
        }
        $failed = EofficeDeliveryOutbox::query()->findOrFail($failedId);
        self::assertSame('failed', $failed->status);
        self::assertSame(1, (int) $failed->attempts);
        self::assertNotNull($failed->next_retry_at);
        self::assertSame('Outbound provider delivery failed.', $failed->last_error_message);
        $failed->next_retry_at = null;
        $failed->saveOrFail();
        $provider->fail = false;
        app(DeliveryOutboxService::class)->process($failedId);
        $this->assertDatabaseHas('eoffice_delivery_outbox', ['id' => $failedId, 'status' => 'sent', 'attempts' => 2]);
        self::assertNotNull($this->latestMongoDocumentByKey('integration_events', ['action' => 'eoffice.email.outbound.send']));
        self::assertNotNull($this->latestMongoDocumentByKey('job_events', ['action' => 'eoffice.delivery.send']));
    }

    public function test_max_attempts_stops_retry_and_rolled_back_queue_never_calls_provider(): void
    {
        [$templateId, $versionId] = $this->emailTemplate(true);
        [$documentId] = $this->deliverableDocument($templateId, 1);
        Queue::fake();
        $outboxId = (string) $this->postJson("/api/eoffice/documents/{$documentId}/send", ['email_template_version_id' => $versionId])
            ->assertOk()->json('data.0.id');
        DB::table('eoffice_delivery_outbox')->where('id', $outboxId)->update(['status' => 'failed', 'attempts' => 4, 'max_attempts' => 5]);
        $provider = new Batch07FakeOutboundProvider(fail: true);
        app()->instance(OutboundMailProviderRegistry::class, new OutboundMailProviderRegistry([$provider]));
        app(DeliveryOutboxService::class)->process($outboxId);
        $this->assertDatabaseHas('eoffice_delivery_outbox', ['id' => $outboxId, 'status' => 'failed', 'attempts' => 5]);
        self::assertNull(DB::table('eoffice_delivery_outbox')->where('id', $outboxId)->value('next_retry_at'));

        [$rollbackDocument] = $this->deliverableDocument($templateId, 1);
        $before = DB::table('eoffice_delivery_outbox')->count();
        try {
            DB::transaction(function () use ($rollbackDocument, $versionId): void {
                app(QueueDocumentDeliveryService::class)->queue($rollbackDocument, ['email_template_version_id' => $versionId], $this->actor);
                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException) {
        }
        self::assertSame($before, DB::table('eoffice_delivery_outbox')->count());
        self::assertSame(1, $provider->calls, 'Only the explicit max-attempt processing called the provider.');
    }

    /** @return array{int,int} */
    private function emailTemplate(bool $publish, string $subject = 'Letter {{document.subject}} to {{recipient.name}}'): array
    {
        $template = $this->postJson('/api/eoffice/settings/email-templates', [
            'code' => 'mail-'.Str::lower(Str::random(8)), 'name' => 'Official Delivery',
        ])->assertCreated();
        $templateId = (int) $template->json('data.id');
        $version = $this->postJson("/api/eoffice/settings/email-templates/{$templateId}/versions", [
            'subject_template' => $subject, 'body_html' => '<p>Hello {{recipient.name}}</p>',
            'body_text' => 'Hello {{recipient.name}}', 'variable_schema' => ['recipient.name' => ['type' => 'string']],
        ])->assertCreated();
        $versionId = (int) $version->json('data.id');
        if ($publish) {
            $this->postJson("/api/eoffice/settings/email-template-versions/{$versionId}/publish")->assertOk();
        }

        return [$templateId, $versionId];
    }

    /** @return array{string,string} */
    private function deliverableDocument(int $templateId, int $recipientCount = 3): array
    {
        $fileId = (int) $this->post('/api/eoffice/documents/files', [
            'file' => UploadedFile::fake()->create('delivery.pdf', 8, 'application/pdf'),
            'description' => 'Authorized delivery attachment',
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.file_id');
        $typeId = (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'delivery-'.Str::lower(Str::random(8)), 'name' => 'Delivery Letter', 'direction' => 'outgoing',
            'requires_number' => false, 'default_email_template_id' => $templateId,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $roles = ['to', 'cc', 'bcc'];
        $recipients = [];
        for ($i = 0; $i < $recipientCount; $i++) {
            $recipients[] = ['type' => 'external', 'name' => 'Recipient '.($i + 1),
                'email' => "recipient{$i}@example.test", 'role' => $roles[$i]];
        }
        $created = $this->postJson('/api/eoffice/documents', [
            'document_type_id' => $typeId, 'direction' => 'outgoing', 'subject' => 'Ready letter', 'recipients' => $recipients,
            'attachments' => [['file_id' => $fileId, 'file_role' => 'attachment']],
        ])->assertCreated();
        $documentId = (string) $created->json('data.id');
        $versionId = (string) DB::table('eoffice_document_versions')->where('document_id', $documentId)->value('id');
        DB::table('eoffice_document_versions')->where('id', $versionId)->update(['is_final' => true, 'checksum_sha256' => hash('sha256', 'final')]);
        DB::table('eoffice_documents')->where('id', $documentId)->update(['status' => 'signed', 'document_number' => 'DOC/'.Str::upper(Str::random(8))]);

        return [$documentId, $versionId];
    }
}

final class Batch07FakeOutboundProvider implements OutboundMailProviderInterface
{
    public int $calls = 0;

    public function __construct(public bool $fail = false) {}

    public function code(): string
    {
        return 'smtp';
    }

    public function send(EofficeDeliveryOutbox $outbox): OutboundMailResult
    {
        $this->calls++;
        if ($this->fail) {
            throw new RuntimeException('provider secret=must-not-leak');
        }

        return new OutboundMailResult('fake-'.$outbox->id);
    }
}
