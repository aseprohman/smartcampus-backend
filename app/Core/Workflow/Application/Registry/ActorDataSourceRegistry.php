<?php

namespace App\Core\Workflow\Application\Registry;

use App\Core\Workflow\Domain\Contracts\WorkflowActorDataSourceInterface;
use App\Core\Workflow\Domain\Exceptions\WorkflowException;

final class ActorDataSourceRegistry
{
    /** @var array<string, WorkflowActorDataSourceInterface> */
    private array $sources = [];

    public function register(WorkflowActorDataSourceInterface $source): void
    {
        $this->sources[$source->code()] = $source;
    }

    public function get(string $code): WorkflowActorDataSourceInterface
    {
        if (! isset($this->sources[$code])) {
            throw new WorkflowException("Actor data source [{$code}] is not registered.", 'ACTOR_DATA_SOURCE_NOT_FOUND');
        }

        return $this->sources[$code];
    }

    /** @return list<array<string, mixed>> */
    public function catalog(): array
    {
        return array_values(array_map(static fn (WorkflowActorDataSourceInterface $source): array => [
            'code' => $source->code(),
            'actor_field' => $source->actorField(),
            'fields' => array_keys($source->exposedFields()),
            'operators' => $source->allowedOperators(),
        ], $this->sources));
    }
}
