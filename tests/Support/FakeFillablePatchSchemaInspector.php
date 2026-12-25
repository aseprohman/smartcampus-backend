<?php

namespace Tests\Support;

use App\Core\Application\Support\Scaffolding\SchemaInspectorInterface;

final class FakeFillablePatchSchemaInspector implements SchemaInspectorInterface
{
    /**
     * @return array<string, array{table:string,columns:array<int, array<string, mixed>>,indexes:array<int, array<string, mixed>>,foreign_keys:array<int, array<string, mixed>>}>
     */
    private function schemas(): array
    {
        return [
            'm_beasiswa' => [
                'table' => 'm_beasiswa',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false, 'default' => null],
                    ['name' => 'beasiswa', 'type_name' => 'varchar', 'nullable' => false, 'default' => null],
                    ['name' => 'id_jenis_beasiswa', 'type_name' => 'int4', 'nullable' => true, 'default' => null],
                    ['name' => 'is_active', 'type_name' => 'bool', 'nullable' => true, 'default' => null],
                    ['name' => 'sponsor', 'type_name' => 'varchar', 'nullable' => true, 'default' => null],
                    ['name' => 'nominal', 'type_name' => 'numeric', 'nullable' => true, 'default' => null],
                    ['name' => 'persentase', 'type_name' => 'numeric', 'nullable' => true, 'default' => null],
                    ['name' => 'is_persentase', 'type_name' => 'bool', 'nullable' => true, 'default' => null],
                    ['name' => 'is_all_komponen', 'type_name' => 'bool', 'nullable' => true, 'default' => null],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true, 'default' => null],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true, 'default' => null],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true, 'default' => null],
                ],
                'indexes' => [
                    ['name' => 'm_beasiswa_pkey', 'columns' => ['id'], 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
            'm_jenis_beasiswa' => [
                'table' => 'm_jenis_beasiswa',
                'columns' => [
                    ['name' => 'id', 'type_name' => 'int4', 'nullable' => false, 'default' => null],
                    ['name' => 'nama', 'type_name' => 'varchar', 'nullable' => false, 'default' => null],
                    ['name' => 'keterangan', 'type_name' => 'text', 'nullable' => true, 'default' => null],
                    ['name' => 'created_at', 'type_name' => 'timestamptz', 'nullable' => true, 'default' => null],
                    ['name' => 'updated_at', 'type_name' => 'timestamptz', 'nullable' => true, 'default' => null],
                    ['name' => 'deleted_at', 'type_name' => 'timestamptz', 'nullable' => true, 'default' => null],
                ],
                'indexes' => [
                    ['name' => 'm_jenis_beasiswa_pkey', 'columns' => ['id'], 'primary' => true],
                ],
                'foreign_keys' => [],
            ],
        ];
    }

    public function inspectTable(string $table, ?string $connection = null): array
    {
        return $this->schemas()[$this->normalizeTable($table)];
    }

    public function getTableListing(?string $connection = null): array
    {
        return array_keys($this->schemas());
    }

    public function hasTable(string $table, ?string $connection = null): bool
    {
        return array_key_exists($this->normalizeTable($table), $this->schemas());
    }

    public function hasColumn(string $table, string $column, ?string $connection = null): bool
    {
        foreach ($this->inspectTable($table, $connection)['columns'] as $item) {
            if ($item['name'] === $column) {
                return true;
            }
        }

        return false;
    }

    private function normalizeTable(string $table): string
    {
        return str_contains($table, '.')
            ? (string) substr($table, strrpos($table, '.') + 1)
            : $table;
    }
}
