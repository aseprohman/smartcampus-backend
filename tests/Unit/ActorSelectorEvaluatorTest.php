<?php

namespace Tests\Unit;

use App\Core\Workflow\Application\Registry\ActorDataSourceRegistry;
use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Services\ActorSelectorEvaluator;
use App\Core\Workflow\Application\Services\SafeActorQueryCompiler;
use App\Core\Workflow\Domain\Contracts\ActorResolverInterface;
use App\Core\Workflow\Domain\ValueObjects\ActorCandidate;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionContext;
use App\Core\Workflow\Domain\ValueObjects\ActorResolutionResult;
use App\Core\Workflow\Domain\ValueObjects\SubjectReference;
use PHPUnit\Framework\TestCase;

final class ActorSelectorEvaluatorTest extends TestCase
{
    public function test_all_intersects_role_and_relationship_candidates(): void
    {
        $evaluator = $this->evaluator(['role' => [10, 20], 'advisor' => [20, 30]]);
        $result = $evaluator->evaluate(['all' => [
            ['resolver' => 'role'], ['resolver' => 'advisor'],
        ]], $this->context());

        self::assertSame([20], array_keys($result));
        self::assertSame(['source' => 'advisor'], $result[20]->evidence);
    }

    public function test_any_and_exclude_compose_without_exposing_queries(): void
    {
        $evaluator = $this->evaluator(['team' => [10, 20], 'blocked' => [20], 'extra' => [30]]);
        $result = $evaluator->evaluate(['any' => [
            ['exclude' => ['from' => ['resolver' => 'team'], 'actors' => ['resolver' => 'blocked']]],
            ['resolver' => 'extra'],
        ]], $this->context());

        self::assertSame([10, 30], array_keys($result));
    }

    /** @param array<string, list<int>> $sets */
    private function evaluator(array $sets): ActorSelectorEvaluator
    {
        $registry = new ActorResolverRegistry;
        foreach ($sets as $code => $ids) {
            $registry->register(new class($code, $ids) implements ActorResolverInterface
            {
                /** @param list<int> $ids */
                public function __construct(private string $resolverCode, private array $ids) {}

                public function code(): string
                {
                    return $this->resolverCode;
                }

                public function validateParameters(array $parameters): void {}

                public function resolve(ActorResolutionContext $context, array $parameters = []): ActorResolutionResult
                {
                    return new ActorResolutionResult(array_map(fn (int $id): ActorCandidate => new ActorCandidate($id, ['source' => $this->resolverCode]), $this->ids));
                }
            });
        }

        return new ActorSelectorEvaluator($registry, new SafeActorQueryCompiler(new ActorDataSourceRegistry));
    }

    private function context(): ActorResolutionContext
    {
        return new ActorResolutionContext('instance', new SubjectReference('test.subject', '1'), 1, [], 'approval');
    }
}
