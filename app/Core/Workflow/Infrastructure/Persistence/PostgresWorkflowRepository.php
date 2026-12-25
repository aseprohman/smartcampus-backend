<?php

namespace App\Core\Workflow\Infrastructure\Persistence;

use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PostgresWorkflowRepository implements WorkflowRepositoryInterface
{
    public function publishedVersion(string $templateCode): ?array
    {
        $row = DB::table('workflow_template_versions as versions')
            ->join('workflow_templates as templates', 'templates.id', '=', 'versions.template_id')
            ->where('templates.code', $templateCode)
            ->where('templates.status', 'active')
            ->where('versions.status', 'published')
            ->orderByDesc('versions.version')
            ->select(['versions.*', 'templates.code as template_code', 'templates.subject_type'])
            ->first();

        return $row === null ? null : (array) $row;
    }

    public function graph(int $versionId): array
    {
        $version = DB::table('workflow_template_versions')->where('id', $versionId)->first();
        if ($version === null) {
            return [];
        }
        $nodes = DB::table('workflow_nodes')->where('template_version_id', $versionId)->orderBy('created_at')->get()
            ->map(function (object $node): array {
                $item = (array) $node;
                $item['config'] = $this->json($node->config ?? null);
                $item['ui_metadata'] = $this->json($node->ui_metadata ?? null);
                $item['position_x'] = (float) $node->position_x;
                $item['position_y'] = (float) $node->position_y;
                $item['allow_self_approval'] = (bool) $node->allow_self_approval;
                $item['approver_rules'] = DB::table('workflow_approver_rules')->where('node_id', $node->id)
                    ->orderBy('priority')->get()->map(fn (object $rule): array => [
                        'id' => (int) $rule->id,
                        'actor_resolver_version_id' => $rule->actor_resolver_version_id === null ? null : (int) $rule->actor_resolver_version_id,
                        'priority' => (int) $rule->priority,
                        'selector' => $this->json($rule->selector),
                        'is_required' => (bool) $rule->is_required,
                    ])->all();

                return $item;
            })->all();
        $transitions = DB::table('workflow_transitions')->where('template_version_id', $versionId)
            ->orderBy('priority')->get()->map(function (object $transition): array {
                $item = (array) $transition;
                $item['condition'] = $this->json($transition->condition ?? null);

                return $item;
            })->all();

        return [
            'version' => array_merge((array) $version, ['graph_revision' => (int) $version->graph_revision]),
            'nodes' => $nodes,
            'transitions' => $transitions,
        ];
    }

    public function createInstance(array $attributes): string
    {
        $id = (string) ($attributes['id'] ?? Str::uuid());
        DB::table('workflow_instances')->insert(array_merge($attributes, ['id' => $id]));

        return $id;
    }

    public function lockInstance(string $instanceId): ?object
    {
        return DB::table('workflow_instances')->where('id', $instanceId)->lockForUpdate()->first();
    }

    public function instanceIdByIdempotency(string $idempotencyKey): ?string
    {
        $id = DB::table('workflow_instances')->where('idempotency_key', $idempotencyKey)->value('id');

        return $id === null ? null : (string) $id;
    }

    public function instanceDetail(string $instanceId): ?array
    {
        $instance = DB::table('workflow_instances as instances')
            ->join('workflow_template_versions as versions', 'versions.id', '=', 'instances.template_version_id')
            ->join('workflow_templates as templates', 'templates.id', '=', 'versions.template_id')
            ->where('instances.id', $instanceId)
            ->select(['instances.*', 'templates.code as template_code', 'templates.name as template_name', 'versions.version as template_version'])
            ->first();
        if ($instance === null) {
            return null;
        }
        $nodes = DB::table('workflow_node_instances as runs')
            ->join('workflow_nodes as nodes', 'nodes.id', '=', 'runs.node_id')
            ->where('runs.instance_id', $instanceId)
            ->select(['runs.*', 'nodes.node_key', 'nodes.name', 'nodes.node_type', 'nodes.gateway_type'])
            ->orderBy('runs.created_at')->get()->map(function (object $node): array {
                $item = (array) $node;
                $item['result'] = $this->json($node->result ?? null);
                $item['assignments'] = DB::table('workflow_approver_assignments')->where('node_instance_id', $node->id)
                    ->orderBy('created_at')->get()->map(function (object $assignment): array {
                        $data = (array) $assignment;
                        $data['eligibility_snapshot'] = $this->json($assignment->eligibility_snapshot ?? null);

                        return $data;
                    })->all();

                return $item;
            })->all();
        $events = DB::table('workflow_events')->where('instance_id', $instanceId)->orderBy('id')->get()
            ->map(function (object $event): array {
                $item = (array) $event;
                $item['payload'] = $this->json($event->payload ?? null);

                return $item;
            })->all();
        $data = (array) $instance;
        $data['context'] = $this->json($instance->context ?? null);
        $data['node_instances'] = $nodes;
        $data['events'] = $events;
        $data['graph'] = $this->graph((int) $instance->template_version_id);

        return $data;
    }

    public function updateInstance(string $instanceId, array $attributes): void
    {
        DB::table('workflow_instances')->where('id', $instanceId)->update($attributes);
    }

    public function createNodeInstance(array $attributes): string
    {
        $id = (string) ($attributes['id'] ?? Str::uuid());
        DB::table('workflow_node_instances')->insert(array_merge($attributes, ['id' => $id]));

        return $id;
    }

    public function updateNodeInstance(string $nodeInstanceId, array $attributes): void
    {
        DB::table('workflow_node_instances')->where('id', $nodeInstanceId)->update($attributes);
    }

    public function lockNodeInstance(string $nodeInstanceId): ?object
    {
        return DB::table('workflow_node_instances as node_runs')
            ->join('workflow_nodes as nodes', 'nodes.id', '=', 'node_runs.node_id')
            ->join('workflow_instances as instances', 'instances.id', '=', 'node_runs.instance_id')
            ->where('node_runs.id', $nodeInstanceId)
            ->select([
                'node_runs.*', 'nodes.node_key', 'nodes.node_type', 'nodes.config as node_config',
                'instances.template_version_id', 'instances.subject_type', 'instances.subject_id',
                'instances.requester_user_id', 'instances.context as instance_context',
                'instances.status as instance_status', 'instances.lock_version',
            ])->lockForUpdate()->first();
    }

    public function nodeInstance(string $nodeInstanceId): ?object
    {
        return DB::table('workflow_node_instances')->where('id', $nodeInstanceId)->first();
    }

    public function createAssignments(array $assignments): void
    {
        if ($assignments !== []) {
            DB::table('workflow_approver_assignments')->insert($assignments);
        }
    }

    public function lockAssignment(string $assignmentId, int $actorUserId): ?object
    {
        return DB::table('workflow_approver_assignments as assignments')
            ->join('workflow_node_instances as node_runs', 'node_runs.id', '=', 'assignments.node_instance_id')
            ->join('workflow_nodes as nodes', 'nodes.id', '=', 'node_runs.node_id')
            ->join('workflow_instances as instances', 'instances.id', '=', 'node_runs.instance_id')
            ->where('assignments.id', $assignmentId)->where('assignments.approver_user_id', $actorUserId)
            ->select([
                'assignments.*', 'node_runs.instance_id', 'node_runs.node_id', 'node_runs.status as node_status',
                'nodes.node_key', 'nodes.approval_policy', 'nodes.quorum_required', 'nodes.config as node_config', 'instances.status as instance_status',
                'instances.subject_type', 'instances.subject_id', 'instances.requester_user_id', 'instances.context',
            ])->lockForUpdate()->first();
    }

    public function updateAssignment(string $assignmentId, array $attributes): void
    {
        DB::table('workflow_approver_assignments')->where('id', $assignmentId)->update($attributes);
    }

    public function cancelPendingAssignments(string $nodeInstanceId, ?string $exceptAssignmentId = null): void
    {
        $query = DB::table('workflow_approver_assignments')->where('node_instance_id', $nodeInstanceId)->where('status', 'pending');
        if ($exceptAssignmentId !== null) {
            $query->where('id', '!=', $exceptAssignmentId);
        }
        $query->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    public function nodeAssignments(string $nodeInstanceId): array
    {
        return DB::table('workflow_approver_assignments')->where('node_instance_id', $nodeInstanceId)->orderBy('created_at')->get()->all();
    }

    public function activeNodeInstances(string $instanceId): array
    {
        return DB::table('workflow_node_instances')->where('instance_id', $instanceId)->whereIn('status', ['waiting', 'active', 'failed', 'blocked'])->lockForUpdate()->get()->all();
    }

    public function cancelActiveNodes(string $instanceId, ?string $exceptNodeInstanceId = null): void
    {
        $query = DB::table('workflow_node_instances')->where('instance_id', $instanceId)
            ->whereIn('status', ['waiting', 'active', 'failed', 'blocked']);
        if ($exceptNodeInstanceId !== null) {
            $query->where('id', '!=', $exceptNodeInstanceId);
        }
        $ids = (clone $query)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('workflow_approver_assignments')->whereIn('node_instance_id', $ids)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'updated_at' => now()]);
            $query->update(['status' => 'cancelled', 'resolved_at' => now(), 'updated_at' => now()]);
        }
    }

    public function nextAttempt(string $instanceId, string $nodeId): int
    {
        return ((int) DB::table('workflow_node_instances')->where('instance_id', $instanceId)->where('node_id', $nodeId)->max('attempt')) + 1;
    }

    public function hasActiveApprovalNode(string $instanceId): bool
    {
        return DB::table('workflow_node_instances as node_runs')
            ->join('workflow_nodes as nodes', 'nodes.id', '=', 'node_runs.node_id')
            ->where('node_runs.instance_id', $instanceId)
            ->where('nodes.node_type', 'approval')
            ->whereIn('node_runs.status', ['waiting', 'active'])
            ->exists();
    }

    public function transitionsFrom(string $nodeId, string $outcome): array
    {
        $outcomes = $outcome === 'rejected' ? ['rejected'] : array_values(array_unique([$outcome, 'completed']));

        return DB::table('workflow_transitions')->where('from_node_id', $nodeId)
            ->whereIn('outcome', $outcomes)->orderBy('priority')->get()->all();
    }

    public function recordTransition(array $attributes): bool
    {
        return DB::table('workflow_transition_events')->insertOrIgnore($attributes) === 1;
    }

    public function arrivalCount(string $instanceId, string $nodeId): int
    {
        return DB::table('workflow_transition_events')->where('instance_id', $instanceId)->where('to_node_id', $nodeId)
            ->count();
    }

    public function incomingCount(string $nodeId): int
    {
        return DB::table('workflow_transitions')->where('to_node_id', $nodeId)->where('outcome', '!=', 'rejected')->count();
    }

    public function recordEvent(string $instanceId, string $eventType, ?int $actorUserId, ?string $nodeInstanceId, array $payload = [], ?string $idempotencyKey = null, ?string $correlationId = null): void
    {
        DB::table('workflow_events')->insert([
            'instance_id' => $instanceId,
            'node_instance_id' => $nodeInstanceId,
            'actor_user_id' => $actorUserId,
            'correlation_id' => $correlationId,
            'event_type' => $eventType,
            'payload' => $this->encode($payload),
            'idempotency_key' => $idempotencyKey,
            'occurred_at' => now(),
        ]);
    }

    public function eventExists(string $instanceId, string $idempotencyKey): bool
    {
        return DB::table('workflow_events')->where('instance_id', $instanceId)->where('idempotency_key', $idempotencyKey)->exists();
    }

    public function inbox(int $actorUserId, int $page = 1, int $perPage = 20): array
    {
        $base = DB::table('workflow_approver_assignments as assignments')
            ->join('workflow_node_instances as node_runs', 'node_runs.id', '=', 'assignments.node_instance_id')
            ->join('workflow_nodes as nodes', 'nodes.id', '=', 'node_runs.node_id')
            ->join('workflow_instances as instances', 'instances.id', '=', 'node_runs.instance_id')
            ->join('workflow_template_versions as versions', 'versions.id', '=', 'instances.template_version_id')
            ->join('workflow_templates as templates', 'templates.id', '=', 'versions.template_id')
            ->where('assignments.approver_user_id', $actorUserId)->where('assignments.status', 'pending')
            ->where('node_runs.status', 'active')->where('instances.status', 'running');
        $total = (clone $base)->count();
        $items = $base->select([
            'assignments.id', 'assignments.node_instance_id', 'assignments.created_at', 'instances.id as instance_id',
            'instances.subject_type', 'instances.subject_id', 'instances.requester_user_id', 'instances.context',
            'templates.code as template_code', 'templates.name as template_name', 'nodes.node_key', 'nodes.name as node_name', 'nodes.config as node_config',
        ])->orderBy('assignments.created_at')->forPage($page, $perPage)->get()->map(function (object $item): array {
            $data = (array) $item;
            $data['context'] = $this->json($item->context ?? null);
            $config = $this->json($item->node_config ?? null) ?? [];
            $data['reject_requires_notes'] = (bool) ($config['reject_requires_notes'] ?? false);
            unset($data['node_config']);

            return $data;
        })->all();

        return ['items' => $items, 'pagination' => [
            'current_page' => $page, 'per_page' => $perPage, 'total' => $total,
            'last_page' => max(1, (int) ceil($total / max(1, $perPage))),
        ]];
    }

    /** @return array<string, mixed>|list<mixed>|null */
    private function json(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            return $value;
        }

        return json_decode((string) $value, true, flags: JSON_THROW_ON_ERROR);
    }

    private function encode(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
