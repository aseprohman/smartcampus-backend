<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Domain\Exceptions\WorkflowException;

final class WorkflowConditionEvaluator
{
    /** @param array<string, mixed>|null $expression */
    public function validate(?array $expression): void
    {
        if ($expression === null || $expression === []) {
            return;
        }
        foreach (['all', 'any'] as $group) {
            if (! array_key_exists($group, $expression)) {
                continue;
            }
            $children = $expression[$group];
            if (! is_array($children) || $children === []) {
                throw new WorkflowException("Condition [{$group}] requires at least one child.", 'INVALID_CONDITION');
            }
            foreach ($children as $child) {
                $this->validate($this->asExpression($child));
            }

            return;
        }
        if (array_key_exists('not', $expression)) {
            $this->validate($this->asExpression($expression['not']));

            return;
        }

        $operator = (string) ($expression['operator'] ?? '');
        if (! in_array($operator, ['eq', 'neq', 'in', 'not_in', 'exists', 'gt', 'gte', 'lt', 'lte'], true)) {
            throw new WorkflowException("Unsupported workflow condition operator [{$operator}].", 'INVALID_CONDITION');
        }
        if (! array_key_exists('left', $expression) && trim((string) ($expression['field'] ?? '')) === '') {
            throw new WorkflowException('Condition requires a left value or field.', 'INVALID_CONDITION');
        }
        $left = $expression['left'] ?? ['path' => (string) $expression['field']];
        if (is_array($left) && array_key_exists('path', $left) && trim((string) $left['path']) === '') {
            throw new WorkflowException('Condition path cannot be empty.', 'INVALID_CONDITION');
        }
        $right = $expression['right'] ?? ($expression['value'] ?? null);
        if (in_array($operator, ['in', 'not_in'], true) && ! is_array($right)) {
            throw new WorkflowException("Condition [{$operator}] requires an array right value.", 'INVALID_CONDITION');
        }
    }

    /** @param array<string, mixed>|null $expression @param array<string, mixed> $variables */
    public function evaluate(?array $expression, array $variables): bool
    {
        $this->validate($expression);
        if ($expression === null || $expression === []) {
            return true;
        }

        if (isset($expression['all'])) {
            return $this->children($expression['all'], 'all', $variables);
        }
        if (isset($expression['any'])) {
            return $this->children($expression['any'], 'any', $variables);
        }
        if (isset($expression['not'])) {
            return ! $this->evaluate($this->asExpression($expression['not']), $variables);
        }

        $operator = (string) ($expression['operator'] ?? '');
        $left = $this->resolveValue($expression['left'] ?? ['path' => (string) ($expression['field'] ?? '')], $variables);
        $right = $this->resolveValue($expression['right'] ?? ($expression['value'] ?? null), $variables);

        return match ($operator) {
            'eq' => $left === $right,
            'neq' => $left !== $right,
            'in' => is_array($right) && in_array($left, $right, true),
            'not_in' => is_array($right) && ! in_array($left, $right, true),
            'exists' => $left !== null,
            'gt' => is_numeric($left) && is_numeric($right) && $left > $right,
            'gte' => is_numeric($left) && is_numeric($right) && $left >= $right,
            'lt' => is_numeric($left) && is_numeric($right) && $left < $right,
            'lte' => is_numeric($left) && is_numeric($right) && $left <= $right,
            default => throw new WorkflowException("Unsupported workflow condition operator [{$operator}].", 'INVALID_CONDITION'),
        };
    }

    private function children(mixed $children, string $mode, array $variables): bool
    {
        if (! is_array($children) || $children === []) {
            throw new WorkflowException("Condition [{$mode}] requires at least one child.", 'INVALID_CONDITION');
        }
        foreach ($children as $child) {
            $result = $this->evaluate($this->asExpression($child), $variables);
            if ($mode === 'all' && ! $result) {
                return false;
            }
            if ($mode === 'any' && $result) {
                return true;
            }
        }

        return $mode === 'all';
    }

    private function resolveValue(mixed $value, array $variables): mixed
    {
        if (is_array($value) && array_key_exists('path', $value)) {
            return data_get($variables, (string) $value['path']);
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private function asExpression(mixed $value): array
    {
        if (! is_array($value)) {
            throw new WorkflowException('Condition expression must be an object.', 'INVALID_CONDITION');
        }

        return $value;
    }
}
