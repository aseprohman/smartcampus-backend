<?php

namespace App\Core\Application\Support\TahunAkademikNormalization;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseTahunAkademikNormalizationRepository implements TahunAkademikNormalizationRepositoryInterface
{
    private const MAPPING_INSERT_CHUNK_SIZE = 500;

    public function getTahunAkademikRows(): array
    {
        return $this->connection()
            ->table('m_tahun_akademik')
            ->select(['id', 'tahun_1', 'tahun_2', 'jenis'])
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): TahunAkademikRow => new TahunAkademikRow(
                id: (int) $row->id,
                tahun1: (int) $row->tahun_1,
                tahun2: (int) $row->tahun_2,
                jenis: (string) $row->jenis,
            ))
            ->all();
    }

    public function countMappingRows(): int
    {
        return (int) $this->connection()->table('m_tahun_mapping')->count();
    }

    public function clearMappingRows(): void
    {
        $this->connection()->table('m_tahun_mapping')->delete();
    }

    public function getForeignKeyReferences(): array
    {
        $rows = $this->connection()->select(
            <<<'SQL'
SELECT
    ns.nspname AS schema_name,
    cls.relname AS table_name,
    att.attname AS column_name
FROM pg_constraint con
JOIN pg_class cls
    ON cls.oid = con.conrelid
JOIN pg_namespace ns
    ON ns.oid = cls.relnamespace
JOIN LATERAL unnest(con.conkey) WITH ORDINALITY AS child_key(attnum, ordinality)
    ON true
JOIN LATERAL unnest(con.confkey) WITH ORDINALITY AS parent_key(attnum, ordinality)
    ON child_key.ordinality = parent_key.ordinality
JOIN pg_attribute att
    ON att.attrelid = con.conrelid
   AND att.attnum = child_key.attnum
JOIN pg_attribute parent_att
    ON parent_att.attrelid = con.confrelid
   AND parent_att.attnum = parent_key.attnum
WHERE con.contype = 'f'
  AND con.confrelid = 'public.m_tahun_akademik'::regclass
  AND parent_att.attname = 'id'
  AND array_length(con.conkey, 1) = 1
ORDER BY ns.nspname, cls.relname, att.attname
SQL
        );

        return array_map(
            static fn (object $row): TahunAkademikForeignKeyReference => new TahunAkademikForeignKeyReference(
                schemaName: (string) $row->schema_name,
                tableName: (string) $row->table_name,
                columnName: (string) $row->column_name,
            ),
            $rows,
        );
    }

    public function repointForeignKeyReference(TahunAkademikForeignKeyReference $reference, int $fromId, int $toId): int
    {
        $sql = sprintf(
            'UPDATE %s SET %s = ? WHERE %s = ?',
            $this->qualifyTable($reference->schemaName, $reference->tableName),
            $this->quoteIdentifier($reference->columnName),
            $this->quoteIdentifier($reference->columnName),
        );

        return $this->connection()->affectingStatement($sql, [$toId, $fromId]);
    }

    public function resolveMergeConflictsForReference(TahunAkademikForeignKeyReference $reference, int $fromId, int $toId): int
    {
        if (
            $reference->schemaName !== 'public'
            || $reference->tableName !== 'mahasiswa_account_study'
            || $reference->columnName !== 'id_tahun_akademik'
        ) {
            return 0;
        }

        $sql = <<<'SQL'
DELETE FROM public.mahasiswa_account_study AS source_row
WHERE source_row.id_tahun_akademik = ?
  AND EXISTS (
      SELECT 1
      FROM public.mahasiswa_account_study AS canonical_row
      WHERE canonical_row.id_mahasiswa_account = source_row.id_mahasiswa_account
        AND canonical_row.id_tahun_akademik = ?
  )
SQL;

        return $this->connection()->affectingStatement($sql, [$fromId, $toId]);
    }

    public function deleteTahunAkademikRows(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        return $this->connection()->table('m_tahun_akademik')->whereIn('id', $ids)->delete();
    }

    public function updateTahunAkademikId(int $fromId, int $toId): void
    {
        $updated = $this->connection()->table('m_tahun_akademik')->where('id', $fromId)->update(['id' => $toId]);

        if ($updated !== 1) {
            throw new \RuntimeException(sprintf('Gagal mengubah id m_tahun_akademik dari %d ke %d.', $fromId, $toId));
        }
    }

    public function insertMappingRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, self::MAPPING_INSERT_CHUNK_SIZE) as $chunk) {
            $this->connection()->table('m_tahun_mapping')->insert($chunk);
        }

        return count($rows);
    }

    public function resetSequence(): ?int
    {
        $maxId = $this->connection()->table('m_tahun_akademik')->max('id');

        if ($maxId === null) {
            return null;
        }

        $this->connection()->selectOne('SELECT setval(?::regclass, ?, true) AS value', ['public.m_tahun_akademik_id_seq', (int) $maxId]);

        return (int) $maxId;
    }

    private function connection(): ConnectionInterface
    {
        return DB::connection();
    }

    private function qualifyTable(string $schema, string $table): string
    {
        return sprintf('%s.%s', $this->quoteIdentifier($schema), $this->quoteIdentifier($table));
    }

    private function quoteIdentifier(string $value): string
    {
        return '"' . str_replace('"', '""', $value) . '"';
    }
}
