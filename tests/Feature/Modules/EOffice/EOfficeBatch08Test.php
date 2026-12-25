<?php

namespace Tests\Feature\Modules\EOffice;

use App\Modules\EOffice\Application\Jobs\SyncEofficeMailboxJob;
use App\Modules\EOffice\Application\Services\Inbound\InboundMailboxProviderRegistry;
use App\Modules\EOffice\Application\Services\Inbound\InboundRuleActionExecutor;
use App\Modules\EOffice\Application\Services\Inbound\MailboxSyncService;
use App\Modules\EOffice\Domain\Contracts\Inbound\InboundMailboxBatch;
use App\Modules\EOffice\Domain\Contracts\Inbound\InboundMailboxProviderInterface;
use App\Modules\EOffice\Domain\Contracts\Inbound\NormalizedInboundMessage;
use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\EOffice\Infrastructure\Eloquent\Inbound\EofficeMailboxes;
use App\Modules\EOffice\Infrastructure\Eloquent\Inbound\EofficeMailboxSyncStates;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use DateTimeImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch08Test extends IamFeatureTestCase
{
    private IamUsers $actor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false, 'eoffice.lock_store' => 'array', 'filesystems.default' => 'local']);
        Storage::fake('local');
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
        $this->actor = $this->createUser();
        $this->actingAs($this->actor, 'api');
    }

    public function test_mailbox_crud_only_accepts_secret_references_and_queues_sync_after_commit(): void
    {
        $this->postJson('/api/eoffice/settings/mailboxes', [
            'code' => 'unsafe', 'name' => 'Unsafe', 'email' => 'unsafe@example.test', 'provider' => 'imap',
            'credential_secret_ref' => 'plaintext-password', 'config' => ['nested' => ['access_token' => 'leak']],
        ])->assertUnprocessable();

        $created = $this->postJson('/api/eoffice/settings/mailboxes', [
            'code' => 'official-inbox', 'name' => 'Official Inbox', 'email' => 'office@example.test',
            'provider' => 'imap', 'credential_secret_ref' => 'vault://eoffice/mailbox/official',
            'config' => ['host' => 'imap.example.test', 'port' => 993],
        ])->assertCreated()->assertJsonPath('data.credential_configured', true)
            ->assertJsonMissingPath('data.credential_secret_ref');
        $mailboxId = (int) $created->json('data.id');
        self::assertSame('vault://eoffice/mailbox/official', DB::table('eoffice_mailboxes')->where('id', $mailboxId)->value('credential_secret_ref'));

        app()->instance(InboundMailboxProviderRegistry::class, new InboundMailboxProviderRegistry([
            new Batch08FakeInboundProvider([]),
        ]));
        DB::table('eoffice_mailboxes')->where('id', $mailboxId)->update(['provider' => 'other']);
        $this->postJson("/api/eoffice/settings/mailboxes/{$mailboxId}/test")
            ->assertOk()->assertJsonPath('data.connected', true)->assertJsonMissingPath('data.credential_secret_ref');

        Queue::fake();
        $this->postJson("/api/eoffice/settings/mailboxes/{$mailboxId}/sync")->assertOk()->assertJsonPath('data.queued', true);
        Queue::assertPushed(SyncEofficeMailboxJob::class, fn ($job) => $job->mailboxId === $mailboxId && $job->afterCommit === true);
    }

    public function test_incremental_cursor_uid_dedup_and_attachments_are_persisted_atomically(): void
    {
        $mailbox = $this->mailbox();
        $first = $this->message('provider-1', [['name' => 'memo.pdf', 'mime' => 'application/pdf', 'contents' => 'pdf']]);
        $second = $this->message('provider-2');
        $provider = new Batch08FakeInboundProvider([
            new InboundMailboxBatch([$first], 'cursor-1', 10, 1, ['history' => 'safe']),
            new InboundMailboxBatch([$first, $second], 'cursor-2', 10, 2, ['history' => 'safe-2']),
        ]);
        app()->instance(InboundMailboxProviderRegistry::class, new InboundMailboxProviderRegistry([$provider]));

        self::assertTrue(app(MailboxSyncService::class)->sync((int) $mailbox->id));
        self::assertTrue(app(MailboxSyncService::class)->sync((int) $mailbox->id));
        self::assertSame(2, DB::table('eoffice_inbound_messages')->where('mailbox_id', $mailbox->id)->count());
        self::assertSame(1, DB::table('eoffice_inbound_message_files')->count());
        $state = EofficeMailboxSyncStates::query()->where('mailbox_id', $mailbox->id)->firstOrFail();
        self::assertSame('cursor-2', $state->provider_cursor);
        self::assertSame(10, (int) $state->uid_validity);
        self::assertSame(2, (int) $state->last_uid);
        self::assertSame('success', $state->sync_status);
        self::assertSame(['', 'cursor-1'], $provider->seenCursors);
    }

    public function test_distributed_lock_blocks_concurrent_fetch_and_failure_does_not_advance_checkpoint_or_leak_error(): void
    {
        $mailbox = $this->mailbox();
        EofficeMailboxSyncStates::query()->create(['mailbox_id' => $mailbox->id, 'folder' => 'INBOX',
            'provider_cursor' => 'stable', 'provider_state' => [], 'sync_status' => 'success']);
        $provider = new Batch08FakeInboundProvider([new InboundMailboxBatch([], 'must-not-advance')]);
        app()->instance(InboundMailboxProviderRegistry::class, new InboundMailboxProviderRegistry([$provider]));
        $lock = Cache::store('array')->lock("eoffice:mailbox:{$mailbox->id}:sync", 300);
        self::assertTrue($lock->get());
        self::assertFalse(app(MailboxSyncService::class)->sync((int) $mailbox->id));
        self::assertSame(0, $provider->calls);
        $lock->release();

        $provider->failure = new RuntimeException('timeout secret=provider-password');
        try {
            app(MailboxSyncService::class)->sync((int) $mailbox->id);
            self::fail('Provider timeout must be retryable by the queue.');
        } catch (RuntimeException) {
        }
        $state = EofficeMailboxSyncStates::query()->where('mailbox_id', $mailbox->id)->firstOrFail();
        self::assertSame('stable', $state->provider_cursor);
        self::assertSame('failed', $state->sync_status);
        self::assertSame('Mailbox synchronization failed.', $state->last_error_message);
        self::assertStringNotContainsString('password', (string) $state->last_error_message);
    }

    public function test_rule_whitelist_priority_stop_auto_register_and_failed_automation_are_recoverable(): void
    {
        $mailbox = $this->mailbox();
        DB::table('eoffice_inbound_rules')->insert([
            ['mailbox_id' => $mailbox->id, 'code' => 'first', 'name' => 'First', 'priority' => 1,
                'conditions' => json_encode(['sender_domain' => 'example.test']),
                'actions' => json_encode(['set_priority' => 'high']), 'stop_processing' => true,
                'is_active' => true, 'created_by' => $this->actor->id, 'created_at' => now()],
            ['mailbox_id' => $mailbox->id, 'code' => 'second', 'name' => 'Second', 'priority' => 2,
                'conditions' => '{}', 'actions' => json_encode(['set_priority' => 'low']), 'stop_processing' => false,
                'is_active' => true, 'created_by' => $this->actor->id, 'created_at' => now()],
        ]);
        $provider = new Batch08FakeInboundProvider([new InboundMailboxBatch([$this->message('rule-1')], 'rule-cursor')]);
        app()->instance(InboundMailboxProviderRegistry::class, new InboundMailboxProviderRegistry([$provider]));
        app(MailboxSyncService::class)->sync((int) $mailbox->id);
        $message = DB::table('eoffice_inbound_messages')->where('provider_message_id', 'rule-1')->first();
        self::assertSame('high', data_get(json_decode($message->metadata, true), 'rule_actions.set_priority'));

        $this->expectException(ValidationException::class);
        app(InboundRuleActionExecutor::class)->execute(['sql' => 'DROP TABLE eoffice_documents']);
    }

    public function test_explicit_auto_register_succeeds_and_invalid_automation_can_be_retried_manually(): void
    {
        $mailbox = $this->mailbox();
        $typeId = (int) DB::table('eoffice_document_types')->insertGetId([
            'code' => 'inbound-'.Str::lower(Str::random(6)), 'name' => 'Inbound Email', 'direction' => 'incoming',
            'requires_number' => false, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('eoffice_inbound_rules')->insert([
            'mailbox_id' => $mailbox->id, 'code' => 'auto', 'name' => 'Auto register', 'priority' => 1,
            'conditions' => '{}', 'actions' => json_encode(['set_document_type' => $typeId, 'auto_register' => true]),
            'stop_processing' => true, 'is_active' => true, 'created_by' => $this->actor->id, 'created_at' => now(),
        ]);
        $provider = new Batch08FakeInboundProvider([new InboundMailboxBatch([$this->message('auto-ok')], 'auto-cursor')]);
        app()->instance(InboundMailboxProviderRegistry::class, new InboundMailboxProviderRegistry([$provider]));
        app(MailboxSyncService::class)->sync((int) $mailbox->id);
        $registered = DB::table('eoffice_inbound_messages')->where('provider_message_id', 'auto-ok')->first();
        self::assertSame('registered', $registered->status, (string) $registered->metadata);
        self::assertNotNull($registered->registered_document_id);

        DB::table('eoffice_inbound_rules')->where('mailbox_id', $mailbox->id)->update([
            'actions' => json_encode(['set_document_type' => 99999999, 'auto_register' => true]),
        ]);
        $provider->batches[] = new InboundMailboxBatch([$this->message('auto-fail')], 'failed-cursor');
        app(MailboxSyncService::class)->sync((int) $mailbox->id);
        $failed = DB::table('eoffice_inbound_messages')->where('provider_message_id', 'auto-fail')->first();
        self::assertSame('failed', $failed->status);
        self::assertSame('Rule automation failed.', data_get(json_decode($failed->metadata, true), 'automation_error'));
        DB::table('eoffice_inbound_rules')->where('mailbox_id', $mailbox->id)->update(['is_active' => false]);
        $this->postJson("/api/eoffice/inbound/{$failed->id}/retry-rules")->assertOk()->assertJsonPath('data.status', 'candidate');
    }

    private function mailbox(): EofficeMailboxes
    {
        $mailbox = new EofficeMailboxes([
            'code' => 'mailbox-'.Str::lower(Str::random(8)), 'name' => 'Inbound', 'email' => Str::random(8).'@example.test',
            'provider' => 'other', 'credential_secret_ref' => 'vault://eoffice/test', 'config' => [],
            'is_active' => true,
        ]);
        $mailbox->created_by = $this->actor->id;
        $mailbox->updated_by = $this->actor->id;
        $mailbox->saveOrFail();

        return $mailbox;
    }

    /** @param list<array{name:string,mime:string,contents:string}> $attachments */
    private function message(string $providerId, array $attachments = []): NormalizedInboundMessage
    {
        return new NormalizedInboundMessage($providerId, "<{$providerId}@example.test>", 'External Sender',
            'sender@example.test', 'Inbound '.$providerId, 'Message body', null,
            new DateTimeImmutable('2026-08-14T10:00:00+07:00'), $attachments, ['provider_label' => 'safe']);
    }
}

final class Batch08FakeInboundProvider implements InboundMailboxProviderInterface
{
    public int $calls = 0;

    /** @var list<string> */
    public array $seenCursors = [];

    public ?RuntimeException $failure = null;

    /** @param list<InboundMailboxBatch> $batches */
    public function __construct(public array $batches) {}

    public function code(): string
    {
        return 'other';
    }

    public function test(EofficeMailboxes $mailbox): array
    {
        return ['connected' => true];
    }

    public function fetch(EofficeMailboxes $mailbox, EofficeMailboxSyncStates $state): InboundMailboxBatch
    {
        $this->calls++;
        $this->seenCursors[] = (string) $state->provider_cursor;
        if ($this->failure instanceof RuntimeException) {
            throw $this->failure;
        }

        return array_shift($this->batches) ?? new InboundMailboxBatch([], $state->provider_cursor, $state->uid_validity, $state->last_uid);
    }
}
