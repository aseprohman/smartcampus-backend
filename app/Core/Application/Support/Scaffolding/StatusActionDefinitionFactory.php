<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Support\Str;

final class StatusActionDefinitionFactory
{
    /**
     * @param array<int, string> $statuses
     * @return array<int, array{value:string,method:string,label:string,ability:string}>
     */
    public function make(array $statuses): array
    {
        return array_map(
            static fn (string $status): array => [
                'value' => $status,
                'method' => Str::camel($status),
                'label' => str_replace('-', ' ', $status),
                'ability' => 'update'.Str::studly(str_replace('-', ' ', $status)).'Status',
            ],
            array_values(array_unique($statuses)),
        );
    }
}
