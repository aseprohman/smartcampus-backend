<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Domain\Contracts\WorkflowRepositoryInterface;

final readonly class WorkflowTransitionRouter
{
    public function __construct(
        private WorkflowRepositoryInterface $repository,
        private WorkflowConditionEvaluator $conditions,
    ) {}

    /** @param array<string, mixed> $node @param array<string, mixed> $variables @return list<string> */
    public function route(object $instance, array $node, string $nodeInstanceId, string $outcome, array $variables): array
    {
        $matches = [];
        foreach ($this->repository->transitionsFrom((string) $node['id'], $outcome) as $transition) {
            $condition = $transition->condition === null ? null : json_decode((string) $transition->condition, true, flags: JSON_THROW_ON_ERROR);
            $result = $this->conditions->evaluate($condition, $variables);
            if (! $result) {
                continue;
            }
            $matches[] = $transition;
            if (($node['gateway_type'] ?? null) !== 'parallel_split') {
                break;
            }
        }

        $fired = [];
        foreach ($matches as $transition) {
            $inserted = $this->repository->recordTransition([
                'instance_id' => (string) $instance->id,
                'transition_id' => (string) $transition->id,
                'from_node_instance_id' => $nodeInstanceId,
                'to_node_id' => (string) $transition->to_node_id,
                'condition_result' => true,
                'fired_at' => now(),
            ]);
            if (! $inserted) {
                continue;
            }
            $fired[] = $transition;
            $this->repository->recordEvent((string) $instance->id, 'transition.fired', null, $nodeInstanceId, [
                'transition_id' => $transition->id, 'to_node_id' => $transition->to_node_id, 'outcome' => $outcome,
            ], correlationId: $this->correlationId($instance));
        }

        return array_values(array_map(static fn (object $transition): string => (string) $transition->to_node_id, $fired));
    }

    private function correlationId(object $instance): ?string
    {
        $context = is_array($instance->context ?? null)
            ? $instance->context
            : json_decode((string) ($instance->context ?? '{}'), true);
        $value = is_array($context) ? ($context['_workflow']['correlation_id'] ?? null) : null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
