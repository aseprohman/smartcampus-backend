<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Registry\WorkflowActionRegistry;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use Illuminate\Support\Facades\DB;

final readonly class WorkflowTemplateValidator
{
    public function __construct(
        private ActorResolverRegistry $resolvers,
        private ?WorkflowActionRegistry $actions = null,
        private ?WorkflowConditionEvaluator $conditions = null,
    ) {}

    /** @param array<string, mixed> $graph @return list<array{path:string, code:string, message:string}> */
    public function validate(array $graph): array
    {
        $errors = [];
        $nodes = is_array($graph['nodes'] ?? null) ? array_values($graph['nodes']) : [];
        $transitions = is_array($graph['transitions'] ?? null) ? array_values($graph['transitions']) : [];
        $ids = [];
        $keys = [];
        $startIds = [];
        $endIds = [];

        foreach ($nodes as $index => $node) {
            if (! is_array($node)) {
                $errors[] = $this->error("nodes.{$index}", 'INVALID_NODE', 'Node must be an object.');

                continue;
            }
            $id = (string) ($node['id'] ?? '');
            $type = (string) ($node['node_type'] ?? '');
            $key = (string) ($node['node_key'] ?? '');
            if ($id === '' || isset($ids[$id])) {
                $errors[] = $this->error("nodes.{$index}.id", 'INVALID_NODE_ID', 'Node id is empty or duplicated.');
            } else {
                $ids[$id] = $node;
            }
            if ($key === '' || isset($keys[$key])) {
                $errors[] = $this->error("nodes.{$index}.node_key", 'INVALID_NODE_KEY', 'Node key is empty or duplicated.');
            } else {
                $keys[$key] = true;
            }
            if (! in_array($type, ['start', 'approval', 'gateway', 'action', 'end'], true)) {
                $errors[] = $this->error("nodes.{$index}.node_type", 'INVALID_NODE_TYPE', 'Unsupported node type.');
            }
            if ($type === 'start') {
                $startIds[] = $id;
            }
            if ($type === 'end') {
                $endIds[] = $id;
            }
            if ($type === 'approval') {
                $policy = (string) ($node['approval_policy'] ?? 'all');
                if (! in_array($policy, ['all', 'any', 'quorum'], true)) {
                    $errors[] = $this->error("nodes.{$index}.approval_policy", 'INVALID_APPROVAL_POLICY', 'Approval policy must be all, any, or quorum.');
                }
                if ($policy === 'quorum' && (int) ($node['quorum_required'] ?? 0) < 1) {
                    $errors[] = $this->error("nodes.{$index}.quorum_required", 'INVALID_QUORUM', 'Quorum must be at least one.');
                }
                $rules = is_array($node['approver_rules'] ?? null) ? $node['approver_rules'] : [];
                if ($rules === []) {
                    $errors[] = $this->error("nodes.{$index}.approver_rules", 'APPROVER_REQUIRED', 'Approval node requires at least one actor selector.');
                }
                foreach ($rules as $ruleIndex => $rule) {
                    $selector = is_array($rule['selector'] ?? null) ? $rule['selector'] : [];
                    $this->validateSelector($selector, "nodes.{$index}.approver_rules.{$ruleIndex}.selector", $errors);
                }
            }
            if ($type === 'gateway') {
                if (! in_array((string) ($node['gateway_type'] ?? ''), ['exclusive', 'parallel_split', 'parallel_join'], true)) {
                    $errors[] = $this->error("nodes.{$index}.gateway_type", 'INVALID_GATEWAY_TYPE', 'Gateway type is required.');
                }
                if (($node['gateway_type'] ?? null) === 'parallel_join'
                    && ! in_array((string) ($node['join_policy'] ?? ''), ['all_incoming', 'any_incoming'], true)) {
                    $errors[] = $this->error("nodes.{$index}.join_policy", 'INVALID_JOIN_POLICY', 'Parallel join requires a valid join policy.');
                }
            }
            if ($type === 'action') {
                $config = is_array($node['config'] ?? null) ? $node['config'] : [];
                try {
                    if ($this->actions === null) {
                        throw new WorkflowException('Workflow action registry is unavailable.', 'WORKFLOW_ACTION_NOT_FOUND');
                    }
                    $code = (string) ($config['action_code'] ?? '');
                    $handler = $this->actions->get($code);
                    $handler->validateConfig($config);
                    if (! in_array((string) ($config['execution'] ?? 'sync'), ['sync', 'async'], true)) {
                        throw new WorkflowException('Action execution must be sync or async.', 'INVALID_WORKFLOW_ACTION');
                    }
                    if ((int) ($config['retry'] ?? 0) < 0 || (int) ($config['retry'] ?? 0) > (int) config('workflow.max_action_retries', 10)) {
                        throw new WorkflowException('Action retry is outside the allowed range.', 'INVALID_WORKFLOW_ACTION');
                    }
                    if (! in_array((string) ($config['queue'] ?? 'default'), config('workflow.action_queues', ['default']), true)) {
                        throw new WorkflowException('Action queue is not allowed.', 'INVALID_WORKFLOW_ACTION');
                    }
                } catch (\Throwable $exception) {
                    $errors[] = $this->error("nodes.{$index}.config", 'INVALID_WORKFLOW_ACTION', $exception->getMessage());
                }
            }
            if ($type === 'end' && isset($node['config']['terminal_outcome'])
                && ! in_array((string) $node['config']['terminal_outcome'], ['completed', 'rejected', 'cancelled'], true)) {
                $errors[] = $this->error("nodes.{$index}.config.terminal_outcome", 'INVALID_TERMINAL_OUTCOME', 'End terminal outcome is invalid.');
            }
        }

        if (count($startIds) !== 1) {
            $errors[] = $this->error('nodes', 'START_NODE_COUNT', 'Workflow must contain exactly one start node.');
        }
        if ($endIds === []) {
            $errors[] = $this->error('nodes', 'END_NODE_REQUIRED', 'Workflow must contain at least one end node.');
        }

        $adjacency = [];
        $allAdjacency = [];
        $outgoing = [];
        foreach ($transitions as $index => $transition) {
            if (! is_array($transition)) {
                $errors[] = $this->error("transitions.{$index}", 'INVALID_TRANSITION', 'Transition must be an object.');

                continue;
            }
            $from = (string) ($transition['from_node_id'] ?? '');
            $to = (string) ($transition['to_node_id'] ?? '');
            if (! isset($ids[$from]) || ! isset($ids[$to])) {
                $errors[] = $this->error("transitions.{$index}", 'UNKNOWN_TRANSITION_NODE', 'Transition references an unknown node.');

                continue;
            }
            if ($from === $to) {
                $errors[] = $this->error("transitions.{$index}", 'SELF_TRANSITION', 'Self transitions are not allowed.');
            }
            $sourceType = (string) ($ids[$from]['node_type'] ?? '');
            $outcome = (string) ($transition['outcome'] ?? 'completed');
            $allowedOutcomes = match ($sourceType) {
                'start' => ['submitted', 'completed'],
                'approval' => ['approved', 'rejected', 'completed'],
                'action' => ['completed', 'failed'],
                'gateway' => ['completed'],
                default => [],
            };
            if (! in_array($outcome, $allowedOutcomes, true)) {
                $errors[] = $this->error("transitions.{$index}.outcome", 'INVALID_TRANSITION_OUTCOME', 'Transition outcome is not valid for its source node.');
            }
            try {
                ($this->conditions ?? new WorkflowConditionEvaluator)->validate(
                    is_array($transition['condition'] ?? null) ? $transition['condition'] : null,
                );
            } catch (\Throwable $exception) {
                $errors[] = $this->error("transitions.{$index}.condition", 'INVALID_CONDITION', $exception->getMessage());
            }
            $allAdjacency[$from][] = $to;
            $outgoing[$from] = ($outgoing[$from] ?? 0) + 1;
            if ((string) ($transition['outcome'] ?? 'completed') !== 'rejected') {
                $adjacency[$from][] = $to;
            }
        }

        foreach ($nodes as $index => $node) {
            if (! is_array($node)) {
                continue;
            }
            $id = (string) ($node['id'] ?? '');
            if (($node['node_type'] ?? null) === 'end' && ($outgoing[$id] ?? 0) > 0) {
                $errors[] = $this->error("nodes.{$index}", 'END_HAS_OUTGOING', 'End node cannot have outgoing transitions.');
            }
            if (($node['node_type'] ?? null) === 'gateway' && ($outgoing[$id] ?? 0) < 1) {
                $errors[] = $this->error("nodes.{$index}", 'GATEWAY_OUTGOING_REQUIRED', 'Gateway requires an outgoing transition.');
            }
        }

        if (count($startIds) === 1) {
            $reachable = $this->reachable($startIds[0], $allAdjacency);
            foreach (array_keys($ids) as $id) {
                if (! isset($reachable[$id])) {
                    $errors[] = $this->error("nodes.{$id}", 'UNREACHABLE_NODE', 'Node is not reachable from start.');
                }
            }
            if ($this->hasCycle($startIds[0], $adjacency)) {
                $errors[] = $this->error('transitions', 'SUCCESS_PATH_CYCLE', 'Only rejected transitions may return to a previous node.');
            }
        }

        return $errors;
    }

    /** @param array<string, mixed> $selector @param list<array{path:string,code:string,message:string}> $errors */
    private function validateSelector(array $selector, string $path, array &$errors): void
    {
        foreach (['all', 'any'] as $group) {
            if (isset($selector[$group])) {
                if (! is_array($selector[$group]) || $selector[$group] === []) {
                    $errors[] = $this->error($path, 'INVALID_ACTOR_SELECTOR', "{$group} requires children.");

                    return;
                }
                foreach ($selector[$group] as $index => $child) {
                    $this->validateSelector(is_array($child) ? $child : [], "{$path}.{$group}.{$index}", $errors);
                }

                return;
            }
        }
        if (isset($selector['resolver'])) {
            try {
                $resolver = $this->resolvers->get((string) $selector['resolver']);
                $resolver->validateParameters(is_array($selector['parameters'] ?? null) ? $selector['parameters'] : []);
            } catch (\Throwable $exception) {
                $errors[] = $this->error($path, 'INVALID_ACTOR_RESOLVER', $exception->getMessage());
            }

            return;
        }
        if (isset($selector['resolver_version_id'])) {
            $exists = DB::table('workflow_actor_resolver_versions')
                ->where('id', (int) $selector['resolver_version_id'])->where('status', 'published')->exists();
            if (! $exists) {
                $errors[] = $this->error($path, 'INVALID_ACTOR_RESOLVER', 'Actor resolver version is not published.');
            }

            return;
        }
        if (isset($selector['exclude']) && is_array($selector['exclude'])) {
            $this->validateSelector(is_array($selector['exclude']['from'] ?? null) ? $selector['exclude']['from'] : [], "{$path}.exclude.from", $errors);
            $this->validateSelector(is_array($selector['exclude']['actors'] ?? null) ? $selector['exclude']['actors'] : [], "{$path}.exclude.actors", $errors);

            return;
        }
        $errors[] = $this->error($path, 'INVALID_ACTOR_SELECTOR', 'Unknown actor selector expression.');
    }

    /** @param array<string, list<string>> $adjacency @return array<string, true> */
    private function reachable(string $start, array $adjacency): array
    {
        $seen = [];
        $stack = [$start];
        while ($stack !== []) {
            $node = array_pop($stack);
            if (isset($seen[$node])) {
                continue;
            }
            $seen[$node] = true;
            foreach ($adjacency[$node] ?? [] as $next) {
                $stack[] = $next;
            }
        }

        return $seen;
    }

    /** @param array<string, list<string>> $adjacency */
    private function hasCycle(string $start, array $adjacency): bool
    {
        $visited = [];
        $active = [];
        $visit = function (string $node) use (&$visit, &$visited, &$active, $adjacency): bool {
            if (isset($active[$node])) {
                return true;
            }
            if (isset($visited[$node])) {
                return false;
            }
            $visited[$node] = true;
            $active[$node] = true;
            foreach ($adjacency[$node] ?? [] as $next) {
                if ($visit($next)) {
                    return true;
                }
            }
            unset($active[$node]);

            return false;
        };

        return $visit($start);
    }

    /** @return array{path:string, code:string, message:string} */
    private function error(string $path, string $code, string $message): array
    {
        return compact('path', 'code', 'message');
    }
}
