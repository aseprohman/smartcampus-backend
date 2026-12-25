<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class DatabaseSchemaInspector implements SchemaInspectorInterface
{
    public function inspectTable(string $table, ?string $connection = null): array
    {
        $builder = $this->builder($connection);
        $normalizedTable = $this->normalizeTableName($table);
        $columns = $this->withPostgresEnumMetadata(
            $builder->getColumns($normalizedTable),
            $table,
            $connection,
        );

        return [
            'table' => $normalizedTable,
            'columns' => $columns,
            'indexes' => $builder->getIndexes($normalizedTable),
            'foreign_keys' => $builder->getForeignKeys($normalizedTable),
        ];
    }

    public function getTableListing(?string $connection = null): array
    {
        return array_values($this->builder($connection)->getTableListing());
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return $this->builder($connection)->hasTable($this->normalizeTableName($table));
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        return $this->builder($connection)->hasColumn($this->normalizeTableName($table), $column);
    }

    public function hasView(string $view, ?string $connection = null): bool
    {
        return $this->builder($connection)->hasView($this->normalizeTableName($view));
    }

    public function hasMaterializedView(string $view, ?string $connection = null): bool
    {
        $connection = $connection === null || trim($connection) === ''
            ? DB::connection()
            : DB::connection($connection);

        if ($connection->getDriverName() !== 'pgsql') {
            return false;
        }

        $table = trim($view);
        $schema = 'public';

        if (str_contains($table, '.')) {
            [$schema, $table] = explode('.', $table, 2);
        }

        $row = $connection->selectOne(
            'select 1 from pg_matviews where schemaname = ? and matviewname = ? limit 1',
            [$schema, $table],
        );

        return $row !== null;
    }

    /**
     * @return array{
     *     table: string,
     *     columns: array<int, array<string, mixed>>,
     *     indexes: array<int, array<string, mixed>>,
     *     foreign_keys: array<int, array<string, mixed>>
     * }
     */
    public function inspectMaterializedView(string $view, ?string $connection = null): array
    {
        return $this->inspectTable($view, $connection);
    }

    private function builder(?string $connection = null): \Illuminate\Database\Schema\Builder
    {
        return $connection === null || trim($connection) === ''
            ? Schema::getFacadeRoot()
            : Schema::connection($connection);
    }

    private function normalizeTableName(string $table): string
    {
        $table = trim($table);

        if (str_contains($table, '.')) {
            $segments = explode('.', $table);

            return (string) end($segments);
        }

        return $table;
    }

    /**
     * @param array<int, array<string, mixed>> $columns
     * @return array<int, array<string, mixed>>
     */
    private function withPostgresEnumMetadata(array $columns, string $table, ?string $connection = null): array
    {
        $database = $connection === null || trim($connection) === ''
            ? DB::connection()
            : DB::connection($connection);

        if ($database->getDriverName() !== 'pgsql') {
            return $columns;
        }

        $segments = explode('.', trim($table), 2);
        $schema = count($segments) === 2 ? $segments[0] : 'public';
        $tableName = count($segments) === 2 ? $segments[1] : $segments[0];

        try {
            $rows = $database->select(
                <<<'SQL'
select
    attribute.attname as column_name,
    enum_type.typname as enum_type,
    enum_value.enumlabel as enum_value
from pg_attribute attribute
join pg_class relation on relation.oid = attribute.attrelid
join pg_namespace namespace on namespace.oid = relation.relnamespace
join pg_type enum_type on enum_type.oid = attribute.atttypid
join pg_enum enum_value on enum_value.enumtypid = enum_type.oid
where namespace.nspname = ?
  and relation.relname = ?
  and attribute.attnum > 0
  and not attribute.attisdropped
order by attribute.attnum, enum_value.enumsortorder
SQL,
                [$schema, $tableName],
            );
        } catch (Throwable) {
            return $columns;
        }

        $enumColumns = [];
        foreach ($rows as $row) {
            $columnName = (string) ($row->column_name ?? '');
            if ($columnName === '') {
                continue;
            }

            $enumColumns[$columnName]['enum_type'] = (string) ($row->enum_type ?? '');
            $enumColumns[$columnName]['enum_values'][] = (string) ($row->enum_value ?? '');
        }

        return array_map(static function (array $column) use ($enumColumns): array {
            $name = (string) ($column['name'] ?? '');

            return isset($enumColumns[$name])
                ? [...$column, ...$enumColumns[$name]]
                : $column;
        }, $columns);
    }
}
