<?php

namespace App\Core\Application\Support\Scaffolding;

interface SchemaInspectorInterface
{
    /**
     * @return array{
     *     table: string,
     *     columns: array<int, array<string, mixed>>,
     *     indexes: array<int, array<string, mixed>>,
     *     foreign_keys: array<int, array<string, mixed>>
     * }
     */
    public function inspectTable(string $table, ?string $connection = null): array;

    /**
     * @return array<int, string>
     */
    public function getTableListing(?string $connection = null): array;

    public function hasTable(string $table, ?string $connection = null): bool;

    public function hasColumn(string $table, string $column, ?string $connection = null): bool;
}
