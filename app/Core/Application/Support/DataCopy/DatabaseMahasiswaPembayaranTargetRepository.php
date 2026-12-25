<?php

namespace App\Core\Application\Support\DataCopy;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

final class DatabaseMahasiswaPembayaranTargetRepository implements MahasiswaPembayaranTargetRepositoryInterface
{
    public const PLACEHOLDER_METODE_PEMBAYARAN_ID = -30010;

    public const PLACEHOLDER_METODE_PEMBAYARAN_LABEL = 'Migrasi Legacy / Tidak Tersedia';

    private const HEADER_INSERT_CHUNK_SIZE = 500;

    private const DETAIL_INSERT_CHUNK_SIZE = 1000;

    public function countExistingHeaderRows(): int
    {
        return (int) $this->connection()->table('mahasiswa_biaya_pembayaran')->count();
    }

    public function countExistingDetailRows(): int
    {
        return (int) $this->connection()->table('mahasiswa_biaya_pembayaran_kombi')->count();
    }

    public function countMahasiswaBiayaKuliahRows(): int
    {
        return (int) $this->connection()->table('mahasiswa_biaya_kuliah')->count();
    }

    public function existingHeaderIds(array $ids): array
    {
        return $this->existingIds('mahasiswa_biaya_pembayaran', $ids);
    }

    public function existingDetailIds(array $ids): array
    {
        return $this->existingIds('mahasiswa_biaya_pembayaran_kombi', $ids);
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

    public function existingMetodePembayaranIds(array $ids): array
    {
        return $this->existingIds('m_metode_pembayaran', $ids);
    }

    public function existingPaymentVendorIds(array $ids): array
    {
        return $this->existingIds('m_payment_vendor', $ids);
    }

    public function mapTahunAkademikIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->connection()
            ->table('m_tahun_mapping')
            ->whereIn('id_tahun_akademik_old', $ids)
            ->pluck('id_tahun_akademik_new', 'id_tahun_akademik_old')
            ->mapWithKeys(static fn (mixed $newId, mixed $oldId): array => [(int) $oldId => (int) $newId])
            ->all();
    }

    public function existingKomponenBiayaIds(array $ids): array
    {
        return $this->existingIds('m_komponen_biaya', $ids);
    }

    public function ensurePlaceholderMetodePembayaran(int $id, string $label): void
    {
        $this->connection()->table('m_metode_pembayaran')->updateOrInsert(
            ['id' => $id],
            [
                'metode_bayar' => $label,
                'keterangan' => 'Dibuat otomatis untuk migrasi data pembayaran legacy.',
                'is_active' => true,
                'is_auto_confirm' => false,
                'is_operator' => false,
                'is_mahasiswa' => true,
                'is_pmb' => false,
                'created_at' => now(),
                'updated_at' => now(),
                'deleted_at' => null,
            ]
        );
    }

    public function insertHeaderRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, self::HEADER_INSERT_CHUNK_SIZE) as $chunk) {
            $this->connection()->table('mahasiswa_biaya_pembayaran')->insert($chunk);
        }

        return count($rows);
    }

    public function insertDetailRows(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach (array_chunk($rows, self::DETAIL_INSERT_CHUNK_SIZE) as $chunk) {
            $this->connection()->table('mahasiswa_biaya_pembayaran_kombi')->insert($chunk);
        }

        return count($rows);
    }

    public function resetHeaderSequence(): ?int
    {
        return $this->resetSequence('public.mahasiswa_biaya_pembayaran', 'public.mahasiswa_biaya_pembayaran_id_seq');
    }

    public function resetDetailSequence(): ?int
    {
        return $this->resetSequence('public.mahasiswa_biaya_pembayaran_kombi', 'public.mahasiswa_biaya_pembayaran_kombi_id_seq');
    }

    private function resetSequence(string $table, string $sequence): ?int
    {
        $maxId = $this->connection()->table(str_replace('public.', '', $table))->max('id');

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
