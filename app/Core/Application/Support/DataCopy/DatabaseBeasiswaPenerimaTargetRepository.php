<?php

namespace App\Core\Application\Support\DataCopy;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseBeasiswaPenerimaTargetRepository implements BeasiswaPenerimaTargetRepositoryInterface
{
    private const HEADER_INSERT_CHUNK_SIZE = 500;

    private const DETAIL_INSERT_CHUNK_SIZE = 1000;

    public function countExistingHeaderRows(): int
    {
        return (int) $this->connection()->table('beasiswa_penerima')->count();
    }

    public function countExistingDetailRows(): int
    {
        return (int) $this->connection()->table('beasiswa_penerima_komponen')->count();
    }

    public function countMahasiswaBiayaKuliahRows(): int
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

    public function existingBeasiswaIds(array $ids): array
    {
        return $this->existingIds('m_beasiswa', $ids);
    }

    public function existingTahunAkademikIds(array $ids): array
    {
        return $this->existingIds('m_tahun_akademik', $ids);
    }

    public function existingKomponenBiayaIds(array $ids): array
    {
        return $this->existingIds('m_komponen_biaya', $ids);
    }

    public function insertHeaderRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, self::HEADER_INSERT_CHUNK_SIZE) as $chunk) {
            $this->connection()->table('beasiswa_penerima')->insert($chunk);
        }

        return count($rows);
    }

    public function insertDetailRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, self::DETAIL_INSERT_CHUNK_SIZE) as $chunk) {
            $this->connection()->table('beasiswa_penerima_komponen')->insert($chunk);
        }

        return count($rows);
    }

    public function resetHeaderSequence(): ?int
    {
        return $this->resetSequence('beasiswa_penerima', 'public.beasiswa_penerima_id_seq');
    }

    public function resetDetailSequence(): ?int
    {
        return $this->resetSequence('beasiswa_penerima_komponen', 'public.beasiswa_penerima_komponen_id_seq');
    }

    private function resetSequence(string $table, string $sequence): ?int
    {
        $maxId = $this->connection()->table($table)->max('id');

        if ($maxId === null) {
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

