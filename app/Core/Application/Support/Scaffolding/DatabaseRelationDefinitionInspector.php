<?php

namespace App\Core\Application\Support\Scaffolding;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseRelationDefinitionInspector
{
    public function relationType(string $relation, string $schema = 'public', ?string $connection = null): ?string
    {
        $database = $this->connection($connection);

        if ($database->getDriverName() !== 'pgsql') {
            throw new RuntimeException('core:module:migrationv4 saat ini membutuhkan koneksi PostgreSQL.');
        }

        $row = $database->selectOne(<<<'SQL'
select c.relkind
from pg_class c
join pg_namespace n on n.oid = c.relnamespace
where n.nspname = ? and c.relname = ?
limit 1
SQL, [$schema, $relation]);

        return match ($row?->relkind) {
            'r', 'p' => 'table',
            'v' => 'view',
            'm' => 'materialized_view',
            default => null,
        };
    }

    public function viewDefinition(string $view, string $schema = 'public', ?string $connection = null): string
    {
        $database = $this->connection($connection);
        $row = $database->selectOne(
            'select pg_get_viewdef(c.oid, true) as definition from pg_class c join pg_namespace n on n.oid = c.relnamespace where n.nspname = ? and c.relname = ? and c.relkind in (\'v\', \'m\') limit 1',
            [$schema, $view],
        );
        $definition = trim((string) ($row?->definition ?? ''));

        if ($definition === '') {
            throw new RuntimeException(sprintf('Definisi view [%s.%s] tidak ditemukan.', $schema, $view));
        }

        return rtrim($definition, "; \t\n\r\0\x0B");
    }

    private function connection(?string $connection): ConnectionInterface
    {
        return $connection === null || trim($connection) === ''
            ? DB::connection()
            : DB::connection($connection);
    }
}
