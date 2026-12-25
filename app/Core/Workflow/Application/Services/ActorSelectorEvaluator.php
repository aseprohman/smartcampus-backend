<?php

namespace App\Core\Workflow\Application\Services;

use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;
use App\Core\Workflow\Domain\ValueObjects\ActorCandidate;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use Illuminate\Support\Facades\DB;

final readonly class ActorSelectorEvaluator
{
    public function __construct(
        private ActorResolverRegistry $resolvers,
        private SafeActorQueryCompiler $queryCompiler,
    ) {}

    /** @param array<string, mixed> $selector @return array<int, ActorCandidate> */
    public function evaluate(array $selector, ActorResolutionContext $context): array
    {
        if (isset($selector['all'])) {
            $sets = $this->childSets($selector['all'], $context);
            $result = array_shift($sets) ?? [];
            foreach ($sets as $set) {
                $result = array_intersect_key($result, $set);
            }

            return $this->mergeEvidence($result, $sets);
        }
        if (isset($selector['any'])) {
            $result = [];
            foreach ($this->childSets($selector['any'], $context) as $set) {
                foreach ($set as $id => $candidate) {
                    $result[$id] = isset($result[$id])
                        ? new ActorCandidate($id, array_merge($result[$id]->evidence, $candidate->evidence))
                        : $candidate;
                }
            }

            return $result;
        }
        if (isset($selector['exclude'])) {
            $config = $selector['exclude'];
            if (! is_array($config) || ! isset($config['from'], $config['actors'])) {
                throw new WorkflowException('exclude requires from and actors selectors.', 'INVALID_ACTOR_SELECTOR');
            }

            return array_diff_key($this->evaluate($config['from'], $context), $this->evaluate($config['actors'], $context));
        }
        if (isset($selector['resolver'])) {
            $parameters = is_array($selector['parameters'] ?? null) ? $selector['parameters'] : [];
            $resolver = $this->resolvers->get((string) $selector['resolver']);
            $resolver->validateParameters($parameters);

            return $resolver->resolve($context, $parameters)->indexed();
        }
        if (isset($selector['resolver_version_id'])) {
            $definition = DB::table('workflow_actor_resolver_versions')
                ->where('id', (int) $selector['resolver_version_id'])->where('status', 'published')->first();
            if ($definition === null) {
                throw new WorkflowException('Published actor resolver version not found.', 'ACTOR_RESOLVER_NOT_FOUND');
            }

            return $this->queryCompiler->execute([
                'data_source_code' => $definition->data_source_code,
                'query_spec' => json_decode((string) $definition->query_spec, true, flags: JSON_THROW_ON_ERROR),
                'definition_hash' => $definition->definition_hash,
            ], $context)->indexed();
        }

        throw new WorkflowException('Unknown actor selector expression.', 'INVALID_ACTOR_SELECTOR');
    }

    /** @return list<array<int, ActorCandidate>> */
    private function childSets(mixed $children, ActorResolutionContext $context): array
    {
        if (! is_array($children) || $children === []) {
            throw new WorkflowException('Actor selector group must contain children.', 'INVALID_ACTOR_SELECTOR');
        }

        return array_map(function (mixed $child) use ($context): array {
            if (! is_array($child)) {
                throw new WorkflowException('Actor selector child must be an object.', 'INVALID_ACTOR_SELECTOR');
            }

            return $this->evaluate($child, $context);
        }, array_values($children));
    }

    /** @param array<int, ActorCandidate> $result @param list<array<int, ActorCandidate>> $sets @return array<int, ActorCandidate> */
    private function mergeEvidence(array $result, array $sets): array
    {
        foreach ($result as $id => $candidate) {
            $evidence = $candidate->evidence;
            foreach ($sets as $set) {
                if (isset($set[$id])) {
                    $evidence = array_merge($evidence, $set[$id]->evidence);
                }
            }
            $result[$id] = new ActorCandidate($id, $evidence);
        }

        return $result;
    }
}
