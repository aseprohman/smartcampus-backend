<?php

namespace App\Modules\Akademik\Infrastructure\Database\Seeders;

use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Modules\Akademik\Application\Workflow\StudyPlanWorkflowDefinition;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class StudyPlanSubmissionWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $resolvers = app(ActorResolverRegistry::class);
        $resolvers->get('academic.student_advisor_of_requester')->validateParameters([]);
        $resolvers->get('iam.users_by_role')->validateParameters(['role_code' => 'operator']);

        DB::transaction(function (): void {
            $template = DB::table('workflow_templates')->where('code', StudyPlanWorkflowDefinition::TEMPLATE_CODE)->lockForUpdate()->first();
            if ($template === null) {
                $templateId = (int) DB::table('workflow_templates')->insertGetId([
                    'code' => StudyPlanWorkflowDefinition::TEMPLATE_CODE,
                    'name' => 'Pengajuan KRS',
                    'description' => 'Mahasiswa mengajukan KRS; dosen wali atau operator dapat menyetujui.',
                    'subject_type' => StudyPlanWorkflowDefinition::SUBJECT_TYPE,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $templateId = (int) $template->id;
                DB::table('workflow_templates')->where('id', $templateId)->update([
                    'deleted_at' => null,
                    'status' => 'active',
                    'updated_at' => now(),
                ]);
            }

            $definitionHash = hash('sha256', json_encode([
                'template' => StudyPlanWorkflowDefinition::TEMPLATE_CODE,
                'nodes' => [
                    ['key' => 'submitted', 'type' => 'start'],
                    ['key' => 'advisor_or_operator_approval', 'type' => 'approval', 'policy' => 'any', 'allow_self_approval' => false,
                        'selector' => ['any' => [
                            ['resolver' => 'academic.student_advisor_of_requester'],
                            ['resolver' => 'iam.users_by_role', 'parameters' => ['role_code' => 'operator']],
                        ]]],
                    ['key' => 'approved', 'type' => 'end'],
                ],
                'transitions' => [
                    ['from' => 'submitted', 'to' => 'advisor_or_operator_approval', 'outcome' => 'completed'],
                    ['from' => 'advisor_or_operator_approval', 'to' => 'approved', 'outcome' => 'approved'],
                ],
            ], JSON_THROW_ON_ERROR));
            $published = DB::table('workflow_template_versions')
                ->where('template_id', $templateId)->where('status', 'published')->lockForUpdate()->first();
            if ($published !== null && hash_equals((string) $published->definition_hash, $definitionHash)) {
                return;
            }
            if ($published !== null) {
                DB::table('workflow_template_versions')->where('id', $published->id)->update([
                    'status' => 'retired', 'updated_at' => now(),
                ]);
            }

            $version = ((int) DB::table('workflow_template_versions')->where('template_id', $templateId)->max('version')) + 1;
            $startId = (string) Str::uuid();
            $approvalId = (string) Str::uuid();
            $endId = (string) Str::uuid();
            $nodes = [
                ['id' => $startId, 'node_key' => 'submitted', 'name' => 'Pengajuan KRS', 'node_type' => 'start', 'position_x' => 0, 'position_y' => 0],
                [
                    'id' => $approvalId, 'node_key' => 'advisor_or_operator_approval', 'name' => 'Persetujuan Dosen Wali atau Operator',
                    'node_type' => 'approval', 'approval_policy' => 'any', 'allow_self_approval' => false,
                    'position_x' => 320, 'position_y' => 0,
                    'approver_rules' => [[
                        'priority' => 100,
                        'selector' => ['any' => [
                            ['resolver' => 'academic.student_advisor_of_requester'],
                            ['resolver' => 'iam.users_by_role', 'parameters' => ['role_code' => 'operator']],
                        ]],
                    ]],
                ],
                ['id' => $endId, 'node_key' => 'approved', 'name' => 'KRS Disetujui', 'node_type' => 'end', 'position_x' => 680, 'position_y' => 0],
            ];
            $transitions = [
                ['id' => (string) Str::uuid(), 'from_node_id' => $startId, 'to_node_id' => $approvalId, 'outcome' => 'completed', 'label' => 'Ajukan', 'priority' => 100],
                ['id' => (string) Str::uuid(), 'from_node_id' => $approvalId, 'to_node_id' => $endId, 'outcome' => 'approved', 'label' => 'Disetujui', 'priority' => 100],
            ];
            $versionId = (int) DB::table('workflow_template_versions')->insertGetId([
                'template_id' => $templateId,
                'version' => $version,
                'graph_revision' => 1,
                'status' => 'published',
                'definition_hash' => $definitionHash,
                'published_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($nodes as $node) {
                DB::table('workflow_nodes')->insert([
                    'id' => $node['id'], 'template_version_id' => $versionId, 'node_key' => $node['node_key'],
                    'name' => $node['name'], 'node_type' => $node['node_type'],
                    'approval_policy' => $node['approval_policy'] ?? null,
                    'allow_self_approval' => $node['allow_self_approval'] ?? false,
                    'position_x' => $node['position_x'], 'position_y' => $node['position_y'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach ($node['approver_rules'] ?? [] as $rule) {
                    DB::table('workflow_approver_rules')->insert([
                        'node_id' => $node['id'], 'priority' => $rule['priority'],
                        'selector' => json_encode($rule['selector'], JSON_THROW_ON_ERROR), 'is_required' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            foreach ($transitions as $transition) {
                DB::table('workflow_transitions')->insert([
                    ...$transition, 'template_version_id' => $versionId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}
