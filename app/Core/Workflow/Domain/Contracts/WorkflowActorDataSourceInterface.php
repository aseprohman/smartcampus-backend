<?php

namespace App\Core\Workflow\Domain\Contracts;

use Illuminate\Database\Query\Builder;

interface WorkflowActorDataSourceInterface
{
    public function code(): string;

    public function newQuery(): Builder;

    public function actorField(): string;

    /** @return array<string, string> public field => qualified database column */
    public function exposedFields(): array;

    /** @return list<string> */
    public function allowedOperators(): array;
}
