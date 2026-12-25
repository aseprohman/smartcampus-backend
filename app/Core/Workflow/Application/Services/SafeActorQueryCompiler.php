<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Application\Registry\ActorDataSourceRegistry;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\ActorCandidate;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;
use Illuminate\Database\Query\Builder;

final readonly class SafeActorQueryCompiler
{
    private const HARD_LIMIT = 500;

    public function __construct(private ActorDataSourceRegistry $sources) {}

    /** @param array<string, mixed> $definition */
    public function execute(array $definition, ActorResolutionContext $context): ActorResolutionResult
    {
        $source = $this->sources->get((string) ($definition['data_source_code'] ?? ''));
        $spec = $definition['query_spec'] ?? [];
        if (! is_array($spec)) {
            throw new WorkflowException('Actor query_spec must be an object.', 'INVALID_ACTOR_QUERY');
        }

        $fields = $source->exposedFields();
        $actorField = (string) ($spec['actor_field'] ?? $source->actorField());
        if (! isset($fields[$actorField])) {
            throw new WorkflowException("Actor field [{$actorField}] is not exposed.", 'INVALID_ACTOR_QUERY');
        }

        $query = $source->newQuery();
        $expression = $spec['filter'] ?? ['all' => $spec['filters'] ?? []];
        $this->applyExpression($query, $expression, $fields, $source->allowedOperators(), $context->variables());

        $ids = $query->select($fields[$actorField])->whereNotNull($fields[$actorField])
            ->distinct()->limit(self::HARD_LIMIT)->pluck($fields[$actorField]);

        return new ActorResolutionResult($ids->map(static fn ($id): ActorCandidate => new ActorCandidate(
            (int) $id,
            ['resolver' => 'admin_query', 'data_source' => $source->code(), 'definition_hash' => $definition['definition_hash'] ?? null],
        ))->all());
    }

    /** @param array<string, string> $fields @param list<string> $operators @param array<string, mixed> $variables */
    private function applyExpression(Builder $query, mixed $expression, array $fields, array $operators, array $variables, string $boolean = 'and'): void
    {
        if (! is_array($expression)) {
            throw new WorkflowException('Actor query expression must be an object.', 'INVALID_ACTOR_QUERY');
        }
        if (isset($expression['all']) || isset($expression['any'])) {
            $key = isset($expression['all']) ? 'all' : 'any';
            $children = $expression[$key];
            if (! is_array($children)) {
                throw new WorkflowException("Actor query {$key} must be an array.", 'INVALID_ACTOR_QUERY');
            }
            $method = $boolean === 'or' ? 'orWhere' : 'where';
            $query->{$method}(function (Builder $nested) use ($children, $key, $fields, $operators, $variables): void {
                foreach (array_values($children) as $index => $child) {
                    $this->applyExpression($nested, $child, $fields, $operators, $variables, $key === 'any' && $index > 0 ? 'or' : 'and');
                }
            });

            return;
        }
        if (isset($expression['exclude'])) {
            $method = $boolean === 'or' ? 'orWhereNot' : 'whereNot';
            $query->{$method}(function (Builder $nested) use ($expression, $fields, $operators, $variables): void {
                $this->applyExpression($nested, $expression['exclude'], $fields, $operators, $variables);
            });

            return;
        }
        $this->applyFilter($query, $expression, $fields, $operators, $variables, $boolean);
    }

    /** @param array<string, string> $fields @param list<string> $operators @param array<string, mixed> $variables */
    private function applyFilter(Builder $query, mixed $filter, array $fields, array $operators, array $variables, string $boolean = 'and'): void
    {
        if (! is_array($filter)) {
            throw new WorkflowException('Actor query filter must be an object.', 'INVALID_ACTOR_QUERY');
        }
        $field = (string) ($filter['field'] ?? '');
        $operator = (string) ($filter['operator'] ?? 'eq');
        if (! isset($fields[$field]) || ! in_array($operator, $operators, true)) {
            throw new WorkflowException("Actor query filter [{$field}:{$operator}] is not allowed.", 'INVALID_ACTOR_QUERY');
        }
        $value = $filter['value'] ?? null;
        if (is_array($value) && array_key_exists('context', $value)) {
            $value = data_get($variables, (string) $value['context']);
        }

        $where = $boolean === 'or' ? 'orWhere' : 'where';
        match ($operator) {
            'eq' => $query->{$where}($fields[$field], '=', $value),
            'neq' => $query->{$where}($fields[$field], '!=', $value),
            'in' => $boolean === 'or' ? $query->orWhereIn($fields[$field], is_array($value) ? $value : []) : $query->whereIn($fields[$field], is_array($value) ? $value : []),
            'not_in' => $boolean === 'or' ? $query->orWhereNotIn($fields[$field], is_array($value) ? $value : []) : $query->whereNotIn($fields[$field], is_array($value) ? $value : []),
            'is_null' => $boolean === 'or' ? $query->orWhereNull($fields[$field]) : $query->whereNull($fields[$field]),
            'not_null' => $boolean === 'or' ? $query->orWhereNotNull($fields[$field]) : $query->whereNotNull($fields[$field]),
            'gt' => $query->{$where}($fields[$field], '>', $value),
            'gte' => $query->{$where}($fields[$field], '>=', $value),
            'lt' => $query->{$where}($fields[$field], '<', $value),
            'lte' => $query->{$where}($fields[$field], '<=', $value),
            default => throw new WorkflowException("Unsupported actor query operator [{$operator}].", 'INVALID_ACTOR_QUERY'),
        };
    }
}
