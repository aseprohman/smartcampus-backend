<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final readonly class WorkflowNodeActivator
{
    public function __construct(
        private WorkflowRepositoryInterface $repository,
        private ActorSelectorEvaluator $actors,
    ) {}

    /**
     * @param  array<string, mixed>  $node
     * @return array{node_instance_id:string,status:string,auto_outcome:string|null,activated:bool}
     */
    public function activate(object $instance, array $node, ?int $actorUserId = null, bool $force = false, ?string $correlationId = null): array
    {
        $incoming = $this->repository->incomingCount((string) $node['id']);
        $attempt = $this->repository->nextAttempt((string) $instance->id, (string) $node['id']);
        $arrivals = $this->repository->arrivalCount((string) $instance->id, (string) $node['id']);
        $joinPolicy = (string) ($node['join_policy'] ?? 'any_incoming');
        $requiredArrivals = $joinPolicy === 'all_incoming' ? max(1, $incoming) * $attempt : $attempt;
        if (! $force && $incoming > 0 && $arrivals < $requiredArrivals) {
            return ['node_instance_id' => '', 'status' => 'waiting', 'auto_outcome' => null, 'activated' => false];
        }

        $nodeInstanceId = (string) Str::uuid();
        $type = (string) $node['node_type'];
        $automatic = in_array($type, ['start', 'gateway', 'end'], true);
        $status = $automatic ? 'completed' : 'active';
        $this->repository->createNodeInstance([
            'id' => $nodeInstanceId,
            'instance_id' => (string) $instance->id,
            'node_id' => (string) $node['id'],
            'attempt' => $attempt,
            'status' => $status,
            'activated_at' => now(),
            'resolved_at' => $automatic ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->repository->recordEvent((string) $instance->id, 'node.activated', $actorUserId, $nodeInstanceId, [
            'node_key' => $node['node_key'], 'attempt' => $attempt, 'node_type' => $type,
        ], correlationId: $correlationId);
        if (in_array($type, ['start', 'gateway'], true)) {
            $this->repository->recordEvent((string) $instance->id, 'node.completed', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'], 'attempt' => $attempt,
            ], correlationId: $correlationId);
        }

        if ($type !== 'approval') {
            return [
                'node_instance_id' => $nodeInstanceId,
                'status' => $status,
                'auto_outcome' => in_array($type, ['action', 'end'], true) ? null : ($type === 'start' ? 'submitted' : 'completed'),
                'activated' => true,
            ];
        }

        $context = new ActorResolutionContext(
            (string) $instance->id,
            new SubjectReference((string) $instance->subject_type, (string) $instance->subject_id),
            (int) $instance->requester_user_id,
            $this->json($instance->context ?? null),
            (string) $node['node_key'],
        );
        $candidates = [];
        $candidateRules = [];
        try {
            foreach (($node['approver_rules'] ?? []) as $rule) {
                foreach ($this->actors->evaluate($rule['selector'], $context) as $userId => $candidate) {
                    $candidates[$userId] = $candidate;
                    $candidateRules[$userId] ??= $rule['id'] ?? null;
                }
            }
            if (! (bool) ($node['allow_self_approval'] ?? false)) {
                unset($candidates[(int) $instance->requester_user_id]);
            }
            if ($candidates !== []) {
                $activeIds = DB::table('iam_users')->whereIn('id', array_keys($candidates))->where('status', 'active')->pluck('id')
                    ->map(static fn ($id): int => (int) $id)->all();
                $candidates = array_intersect_key($candidates, array_fill_keys($activeIds, true));
            }
            $this->repository->recordEvent((string) $instance->id, 'resolver.executed', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'], 'candidate_count' => count($candidates),
            ], correlationId: $correlationId);
        } catch (Throwable $exception) {
            $this->repository->updateNodeInstance($nodeInstanceId, ['status' => 'blocked', 'updated_at' => now()]);
            $this->repository->updateInstance((string) $instance->id, ['status' => 'blocked', 'updated_at' => now()]);
            $this->repository->recordEvent((string) $instance->id, 'resolver.failed', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'], 'error_type' => class_basename($exception),
            ], correlationId: $correlationId);
            $this->repository->recordEvent((string) $instance->id, 'node.failed', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'], 'reason' => 'actor_resolver_failed',
            ], correlationId: $correlationId);
            $this->repository->recordEvent((string) $instance->id, 'instance.blocked', $actorUserId, $nodeInstanceId, [
                'reason' => 'actor_resolver_failed', 'node_key' => $node['node_key'],
            ], correlationId: $correlationId);
            $instance->status = 'blocked';

            return ['node_instance_id' => $nodeInstanceId, 'status' => 'blocked', 'auto_outcome' => null, 'activated' => true];
        }
        if ($candidates === []) {
            $this->repository->updateNodeInstance($nodeInstanceId, ['status' => 'blocked', 'updated_at' => now()]);
            $this->repository->updateInstance((string) $instance->id, ['status' => 'blocked', 'updated_at' => now()]);
            $this->repository->recordEvent((string) $instance->id, 'node.blocked', $actorUserId, $nodeInstanceId, [
                'node_key' => $node['node_key'], 'reason' => 'no_eligible_approver',
            ], correlationId: $correlationId);

            return ['node_instance_id' => $nodeInstanceId, 'status' => 'blocked', 'auto_outcome' => null, 'activated' => true];
        }

        $now = now();
        $this->repository->createAssignments(array_map(static fn ($candidate, $userId): array => [
            'id' => (string) Str::uuid(),
            'node_instance_id' => $nodeInstanceId,
            'approver_user_id' => (int) $userId,
            'source_rule_id' => $candidateRules[$userId],
            'status' => 'pending',
            'eligibility_snapshot' => json_encode($candidate->evidence, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ], array_values($candidates), array_keys($candidates)));

        return ['node_instance_id' => $nodeInstanceId, 'status' => 'active', 'auto_outcome' => null, 'activated' => true];
    }

    /** @return array<string, mixed> */
    private function json(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if ($value === null || $value === '') {
            return [];
        }

        return json_decode((string) $value, true, flags: JSON_THROW_ON_ERROR);
    }
}
