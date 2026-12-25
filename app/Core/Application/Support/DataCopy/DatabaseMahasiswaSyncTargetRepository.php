<?php

namespace App\Core\Application\Support\DataCopy;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseMahasiswaSyncTargetRepository implements MahasiswaSyncTargetRepositoryInterface
{
    public function getColumnMetadata(string $table): array
    {
        return $this->connection()
            ->table('information_schema.columns')
            ->select(['column_name', 'is_nullable'])
            ->where('table_schema', 'public')
            ->where('table_name', $table)
            ->orderBy('ordinal_position')
            ->get()
            ->mapWithKeys(static fn (object $row): array => [
                (string) $row->column_name => [
                    'nullable' => strtoupper((string) $row->is_nullable) === 'YES',
                ],
            ])
            ->all();
    }

    public function getTahunMappingByLogicalKey(): array
    {
        return $this->connection()
            ->table('m_tahun_mapping')
            ->select(['tahun_1', 'tahun_2', 'jenis', 'id_tahun_akademik_new'])
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                $this->logicalKey((int) $row->tahun_1, (int) $row->tahun_2, (string) $row->jenis) => (int) $row->id_tahun_akademik_new,
            ])
            ->all();
    }

    public function existingIds(string $table, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->connection()
            ->table($table)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->mapWithKeys(static fn (mixed $id): array => [$id => true])
            ->all();
    }

    public function mahasiswaProdiByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->connection()
            ->table('mahasiswa')
            ->whereIn('id', $ids)
            ->pluck('id_prodi', 'id')
            ->mapWithKeys(static fn (mixed $idProdi, mixed $id): array => [(int) $id => (int) $idProdi])
            ->all();
    }

    public function programKuliahIdsByLogicalKey(): array
    {
        return $this->connection()
            ->table('program_kuliah')
            ->select(['id', 'id_prodi', 'id_tahun_akademik', 'id_prodi_kelas'])
            ->whereNull('deleted_at')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                $this->programKuliahLogicalKey(
                    (int) $row->id_prodi,
                    (int) $row->id_tahun_akademik,
                    (int) $row->id_prodi_kelas,
                ) => (int) $row->id,
            ])
            ->all();
    }

    public function syncProgramKuliahRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $connection = $this->connection();

        foreach ($rows as $row) {
            $attributes = [
                'id_prodi' => $row['id_prodi'],
                'id_tahun_akademik' => $row['id_tahun_akademik'],
                'id_prodi_kelas' => $row['id_prodi_kelas'],
            ];

            $values = $row;
            unset(
                $values['id'],
                $values['id_prodi'],
                $values['id_tahun_akademik'],
                $values['id_prodi_kelas'],
            );

            $connection->table('program_kuliah')->updateOrInsert($attributes, $values);
        }

        return count($rows);
    }

    public function syncRowsByNaturalKey(string $table, array $rows, array $matchColumns, array $preserveColumns = ['id']): int
    {
        if ($rows === []) {
            return 0;
        }

        $connection = $this->connection();

        foreach ($rows as $row) {
            $attributes = [];

            foreach ($matchColumns as $column) {
                $attributes[$column] = $row[$column] ?? null;
            }

            $values = $row;

            foreach (array_merge($matchColumns, $preserveColumns) as $column) {
                unset($values[$column]);
            }

            $connection->table($table)->updateOrInsert($attributes, $values);
        }

        return count($rows);
    }

    public function upsertRows(string $table, array $rows, array $uniqueBy = ['id'], ?array $updateColumns = null): int
    {
        if ($rows === []) {
            return 0;
        }

        $updateColumns ??= array_values(array_filter(
            array_keys($rows[0]),
            static fn (string $column): bool => ! in_array($column, $uniqueBy, true)
        ));

        if ($updateColumns === []) {
            throw new RuntimeException(sprintf('Tidak ada kolom update untuk upsert table [%s].', $table));
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            $this->connection()->table($table)->upsert($chunk, $uniqueBy, $updateColumns);
        }

        return count($rows);
    }

    public function resetSequence(string $table): ?int
    {
        $maxId = $this->connection()->table($table)->max('id');

        if ($maxId === null) {
            return null;
        }

        $sequence = $this->connection()->scalar(sprintf("SELECT pg_get_serial_sequence('public.%s', 'id')", $table));

        if (! is_string($sequence) || trim($sequence) === '') {
            return null;
        }

        $this->connection()->selectOne('SELECT setval(?::regclass, ?, true) AS value', [$sequence, (int) $maxId]);

        return (int) $maxId;
    }

    private function connection(): ConnectionInterface
    {
        return DB::connection();
    }

    private function logicalKey(int $tahun1, int $tahun2, string $jenis): string
    {
        return sprintf('%d|%d|%s', $tahun1, $tahun2, strtoupper(trim($jenis)));
    }

    private function programKuliahLogicalKey(int $idProdi, int $idTahunAkademik, int $idProdiKelas): string
    {
        return sprintf('%d|%d|%d', $idProdi, $idTahunAkademik, $idProdiKelas);
    }
}
