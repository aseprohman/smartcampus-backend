<?php

namespace App\Core\Application\Support\DataCopy;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseMahasiswaBiayaKuliahTargetRepository implements MahasiswaBiayaKuliahTargetRepositoryInterface
{
    public function countExistingRows(): int
    {
        return (int) $this->connection()->table('mahasiswa_biaya_kuliah')->count();
    }

    public function findMahasiswaAccountIdsByNim(array $nims): array
    {
        if ($nims === []) {
            return [];
        }

        return $this->connection()
            ->table('mahasiswa_account')
            ->whereIn('nim', $nims)
            ->pluck('id', 'nim')
            ->mapWithKeys(static fn (mixed $id, mixed $nim): array => [(string) $nim => (int) $id])
            ->all();
    }

    public function existingKomponenBiayaIds(array $ids): array
    {
        return $this->existingIds('m_komponen_biaya', $ids);
    }

    public function existingTahunAkademikIds(array $ids): array
    {
        return $this->existingIds('m_tahun_akademik', $ids);
    }

    public function insertRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        $this->connection()->table('mahasiswa_biaya_kuliah')->insert($rows);

        return count($rows);
    }

    public function resetSequence(): ?int
    {
        $maxId = $this->connection()->table('mahasiswa_biaya_kuliah')->max('id');

        if ($maxId === null) {
            return null;
        }

        $sequence = $this->connection()->scalar("SELECT pg_get_serial_sequence('public.mahasiswa_biaya_kuliah', 'id')");

        if (! is_string($sequence) || trim($sequence) === '') {
            return null;
        }

        $this->connection()->selectOne('SELECT setval(?::regclass, ?, true) AS value', [$sequence, (int) $maxId]);

        return (int) $maxId;
    }

    /**
     * @param array<int, int> $ids
     * @return array<int, bool>
     */
    private function existingIds(string $table, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->connection()
            ->table($table)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->mapWithKeys(static fn (mixed $id): array => [(int) $id => true])
            ->all();
    }

    private function connection(): ConnectionInterface
    {
        return DB::connection();
    }
}
