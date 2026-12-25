<?php

namespace Tests\Feature\Modules\EOffice;

use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Application\Registry\WorkflowSubjectAdapterRegistry;
use App\Core\Workflow\Application\Services\WorkflowEngine;
use App\Modules\EOffice\Infrastructure\Database\Seeders\EOfficeDatabaseSeeder;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoles;
use App\Modules\IAM\Presentation\Http\Middleware\EnsurePermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Modules\IAM\Feature\IamFeatureTestCase;

final class EOfficeBatch04Test extends IamFeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.defer_until_commit' => false]);
        $this->withoutMiddleware(EnsurePermission::class);
        $this->seed(EOfficeDatabaseSeeder::class);
    }

    public function test_batch_four_routes_and_workflow_extensions_are_registered(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route): bool => str_starts_with((string) $route->getName(), 'eoffice.dispositions.')
            || str_contains((string) $route->getName(), '.dispositions.')
            || in_array($route->getName(), ['eoffice.inbox.index', 'eoffice.documents.submit'], true));
        self::assertCount(11, $routes);
        foreach ($routes as $route) {
            self::assertContains('auth:api', $route->gatherMiddleware());
            self::assertContains('iam.active', $route->gatherMiddleware());
            self::assertNotEmpty(array_filter($route->gatherMiddleware(), fn (string $item): bool => str_starts_with($item, 'permission:eoffice.')));
        }
        self::assertSame('eoffice.document', app(WorkflowSubjectAdapterRegistry::class)->get('eoffice.document')->subjectType());
        $codes = collect(app(WorkflowActionRegistry::class)->catalog())->pluck('code')->all();
        foreach (['allocate_document_number', 'finalize_document_number', 'render_document', 'request_signature',
            'send_email', 'archive_document', 'create_reply_document', 'notify_unit'] as $code) {
            self::assertContains($code, $codes);
        }
    }

    public function test_parallel_child_and_explicit_disposition_lifecycle_with_authorization(): void
    {
        $sender = $this->createUser();
        $first = $this->createUser();
        $second = $this->createUser();
        $documentId = $this->draft($sender);

        $this->actingAs($sender, 'api');
        $created = $this->postJson("/api/eoffice/documents/{$documentId}/dispositions", ['dispositions' => [
            ['to_user_id' => $first->id, 'instruction_text' => 'Review', 'priority' => 'high', 'due_at' => now()->subHour()],
            ['to_user_id' => $second->id, 'instruction_text' => 'Prepare response'],
        ]])->assertCreated();
        self::assertCount(2, $created->json('data'));
        $firstId = (string) $created->json('data.0.id');
        $secondId = (string) $created->json('data.1.id');

        $this->actingAs($second, 'api')->postJson("/api/eoffice/dispositions/{$firstId}/read")->assertForbidden();
        $this->actingAs($first, 'api')->postJson("/api/eoffice/dispositions/{$firstId}/read")
            ->assertOk()->assertJsonPath('data.status', 'read');
        $this->postJson("/api/eoffice/dispositions/{$firstId}/read")->assertConflict();
        $this->postJson("/api/eoffice/dispositions/{$firstId}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');

        $child = $this->postJson("/api/eoffice/documents/{$documentId}/dispositions", ['dispositions' => [[
            'parent_id' => $firstId, 'to_user_id' => $second->id, 'instruction_text' => 'Child task',
        ]]])->assertCreated();
        self::assertSame($firstId, $child->json('data.0.parent_id'));

        $this->postJson("/api/eoffice/dispositions/{$firstId}/start")->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->postJson("/api/eoffice/dispositions/{$firstId}/complete", ['response_note' => 'Done'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->postJson("/api/eoffice/dispositions/{$firstId}/return")->assertConflict();

        $this->actingAs($sender, 'api')->postJson("/api/eoffice/dispositions/{$secondId}/cancel")
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'disposition.sent']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'disposition.completed']));
    }

    public function test_unit_disposition_and_inbox_categories_include_overdue_and_document_tasks(): void
    {
        $sender = $this->createUser();
        $unitActor = $this->createUser();
        $unitId = (int) DB::table('m_unit_kerja')->insertGetId(['kode' => 'U-'.Str::upper(Str::random(6)),
            'unit_kerja' => 'Unit Inbox', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $biodataId = (int) DB::table('hr_biodata')->insertGetId(['nama_lengkap' => 'Unit Actor',
            'created_at' => now(), 'updated_at' => now()]);
        $staffId = (int) DB::table('dosen_staff')->insertGetId(['nip' => 'NIP'.Str::random(8), 'is_dosen' => false,
            'id_unit_kerja' => $unitId, 'id_hr_biodata' => $biodataId, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('iam_users_mapping')->insert(['id_iam_users' => $unitActor->id, 'id_dosen_staff' => $staffId,
            'created_at' => now(), 'updated_at' => now()]);
        $documentId = $this->draft($sender);
        $this->actingAs($sender, 'api')->postJson("/api/eoffice/documents/{$documentId}/dispositions", ['dispositions' => [[
            'to_unit_id' => $unitId, 'instruction_text' => 'Urgent unit task', 'due_at' => now()->subDay(),
        ]]])->assertCreated();

        $this->actingAs($unitActor, 'api')->getJson('/api/eoffice/inbox?category=overdue')
            ->assertOk()->assertJsonPath('data.0.kind', 'disposition')->assertJsonPath('data.0.is_overdue', true);
        $this->getJson("/api/eoffice/documents/{$documentId}/dispositions")->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($sender, 'api')->getJson('/api/eoffice/inbox?category=document_tasks')
            ->assertOk()->assertJsonFragment(['document_id' => $documentId, 'kind' => 'document']);
    }

    public function test_submit_uses_generic_workflow_and_approval_and_rejection_map_document_state(): void
    {
        $requester = $this->createUser();
        $approver = $this->createUser();
        $templateId = $this->workflowTemplate($requester->id, $approver->id);

        $approvedDocument = $this->draft($requester, $templateId);
        $this->actingAs($requester, 'api')->postJson("/api/eoffice/documents/{$approvedDocument}/submit")
            ->assertOk()->assertJsonPath('data.subject_type', 'eoffice.document')
            ->assertJsonPath('data.status', 'running');
        $assignment = DB::table('workflow_approver_assignments as a')->join('workflow_node_instances as n', 'n.id', '=', 'a.node_instance_id')
            ->join('workflow_instances as w', 'w.id', '=', 'n.instance_id')->where('w.subject_id', $approvedDocument)->value('a.id');
        $this->actingAs($approver, 'api')->getJson('/api/eoffice/inbox?category=approval_tasks')
            ->assertOk()->assertJsonFragment(['document_id' => $approvedDocument, 'kind' => 'workflow_approval']);
        app(WorkflowEngine::class)->decide((string) $assignment, (int) $approver->id, 'approved', null, (string) Str::uuid());
        self::assertSame('approved', DB::table('eoffice_documents')->where('id', $approvedDocument)->value('status'));
        $this->actingAs($requester, 'api')->postJson("/api/eoffice/documents/{$approvedDocument}/submit")->assertConflict();

        $rejectedDocument = $this->draft($requester, $templateId);
        $this->postJson("/api/eoffice/documents/{$rejectedDocument}/submit")->assertOk();
        $rejectedAssignment = DB::table('workflow_approver_assignments as a')->join('workflow_node_instances as n', 'n.id', '=', 'a.node_instance_id')
            ->join('workflow_instances as w', 'w.id', '=', 'n.instance_id')->where('w.subject_id', $rejectedDocument)->value('a.id');
        app(WorkflowEngine::class)->decide((string) $rejectedAssignment, (int) $approver->id, 'rejected', 'Revise', (string) Str::uuid());
        self::assertSame('revision_required', DB::table('eoffice_documents')->where('id', $rejectedDocument)->value('status'));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'workflow.started']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'workflow.approved']));
        self::assertNotNull($this->latestMongoDocumentByKey('audit_events', ['action' => 'workflow.rejected']));
    }

    private function draft($actor, ?int $workflowTemplateId = null): string
    {
        $typeId = (int) DB::table('eoffice_document_types')->insertGetId(['code' => 'b4-'.Str::lower(Str::random(8)),
            'name' => 'Batch Four', 'direction' => 'internal', 'is_active' => true,
            'default_workflow_template_id' => $workflowTemplateId, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($actor, 'api');

        return (string) $this->postJson('/api/eoffice/documents', ['document_type_id' => $typeId,
            'direction' => 'internal', 'subject' => 'Batch Four Document'])->assertCreated()->json('data.id');
    }

    private function workflowTemplate(int $requesterId, int $approverId): int
    {
        $role = new IamRoles;
        $role->fill(['code' => 'eoffice-approver-'.Str::lower(Str::random(6)), 'name' => 'EOffice Approver',
            'status' => 'active', 'is_system' => false, 'is_assignable' => true, 'is_lock' => false, 'metadata' => []]);
        $role->saveOrFail();
        DB::table('iam_user_roles')->insert(['id_iam_users' => $approverId, 'id_iam_roles' => $role->id,
            'created_at' => now(), 'updated_at' => now()]);
        $templateId = (int) DB::table('workflow_templates')->insertGetId(['code' => 'eoffice-flow-'.Str::lower(Str::random(8)),
            'name' => 'EOffice Approval', 'subject_type' => 'eoffice.document', 'status' => 'active',
            'created_by' => $requesterId, 'created_at' => now(), 'updated_at' => now()]);
        $versionId = (int) DB::table('workflow_template_versions')->insertGetId(['template_id' => $templateId,
            'version' => 1, 'graph_revision' => 1, 'status' => 'published', 'definition_hash' => str_repeat('a', 64),
            'published_by' => $requesterId, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $start = (string) Str::uuid();
        $approval = (string) Str::uuid();
        $approved = (string) Str::uuid();
        $rejected = (string) Str::uuid();
        foreach ([
            [$start, 'start', 'Start', 'start', null], [$approval, 'approval', 'Approval', 'approval', null],
            [$approved, 'approved', 'Approved', 'end', 'completed'], [$rejected, 'rejected', 'Rejected', 'end', 'rejected'],
        ] as [$id, $key, $name, $type, $terminal]) {
            DB::table('workflow_nodes')->insert(['id' => $id, 'template_version_id' => $versionId, 'node_key' => $key,
                'name' => $name, 'node_type' => $type, 'approval_policy' => $type === 'approval' ? 'any' : null,
                'allow_self_approval' => false, 'position_x' => 0, 'position_y' => 0,
                'config' => $terminal ? json_encode(['terminal_outcome' => $terminal], JSON_THROW_ON_ERROR) : null,
                'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('workflow_approver_rules')->insert(['node_id' => $approval, 'priority' => 100,
            'selector' => json_encode(['resolver' => 'iam.users_by_role', 'parameters' => ['role_code' => $role->code]], JSON_THROW_ON_ERROR),
            'is_required' => true, 'created_at' => now(), 'updated_at' => now()]);
        foreach ([[$start, $approval, 'submitted'], [$approval, $approved, 'approved'], [$approval, $rejected, 'rejected']] as [$from, $to, $outcome]) {
            DB::table('workflow_transitions')->insert(['id' => (string) Str::uuid(), 'template_version_id' => $versionId,
                'from_node_id' => $from, 'to_node_id' => $to, 'outcome' => $outcome, 'priority' => 100,
                'created_at' => now(), 'updated_at' => now()]);
        }

        return $templateId;
    }
}
