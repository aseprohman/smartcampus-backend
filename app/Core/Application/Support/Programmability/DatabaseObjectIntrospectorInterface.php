<?php

namespace App\Core\Application\Support\Programmability;

interface DatabaseObjectIntrospectorInterface
{
    /**
     * @param array<int, string> $types
     * @return array<int, DatabaseObjectDefinition>
     */
    public function inspectOrdered(?string $connection, string $schema, array $types): array;
}
