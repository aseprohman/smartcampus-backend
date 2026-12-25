<?php

namespace App\Core\Workflow\Application\Registry;

use App\Core\Workflow\Domain\Contracts\ActorResolverInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;

final class ActorResolverRegistry
{
    /** @var array<string, ActorResolverInterface> */
    private array $resolvers = [];

    public function register(ActorResolverInterface $resolver): void
    {
        $code = trim($resolver->code());
        if ($code === '') {
            throw new WorkflowException('Actor resolver code cannot be empty.', 'INVALID_ACTOR_RESOLVER');
        }
        $this->resolvers[$code] = $resolver;
    }

    public function get(string $code): ActorResolverInterface
    {
        if (! isset($this->resolvers[$code])) {
            throw new WorkflowException("Actor resolver [{$code}] is not registered.", 'ACTOR_RESOLVER_NOT_FOUND');
        }

        return $this->resolvers[$code];
    }

    /** @return list<array{code:string, type:string}> */
    public function catalog(): array
    {
        return array_values(array_map(
            static fn (ActorResolverInterface $resolver): array => ['code' => $resolver->code(), 'type' => 'class'],
            $this->resolvers,
        ));
    }
}
