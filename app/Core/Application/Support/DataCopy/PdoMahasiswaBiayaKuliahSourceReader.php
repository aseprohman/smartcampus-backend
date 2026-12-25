<?php

namespace App\Core\Application\Support\DataCopy;

use PDO;
use RuntimeException;

final class PdoMahasiswaBiayaKuliahSourceReader implements MahasiswaBiayaKuliahSourceReaderInterface
{
    public function countActiveRows(CopyMahasiswaBiayaKuliahOptions $options): int
    {
        $statement = $this->pdo($options)->query(
            'SELECT count(*) FROM public.mahasiswa_biaya_kuliah WHERE deleted_at IS NULL'
        );

        if ($statement === false) {
            throw new RuntimeException('Gagal menghitung baris source mahasiswa_biaya_kuliah.');
        }

        return (int) $statement->fetchColumn();
    }

    public function iterateActiveRows(CopyMahasiswaBiayaKuliahOptions $options): iterable
    {
        $pdo = $this->pdo($options);
        $lastId = null;

        while (true) {
            $statement = $pdo->prepare($lastId === null ? <<<'SQL'
SELECT
    mbk.id,
    mbk.id_mahasiswa,
    m.nim,
    mbk.id_komponen_biaya,
    mbk.id_tahun_akademik,
    mbk.tagihan,
    mbk.beasiswa,
    mbk.pembayaran,
    mbk.sisa,
    mbk.is_lunas,
    mbk.log_notes::text AS log_notes,
    mbk.created_at::text AS created_at,
    mbk.updated_at::text AS updated_at
FROM public.mahasiswa_biaya_kuliah mbk
LEFT JOIN public.mahasiswa m
    ON m.id = mbk.id_mahasiswa
WHERE mbk.deleted_at IS NULL
ORDER BY mbk.id DESC
LIMIT :limit
SQL : <<<'SQL'
SELECT
    mbk.id,
    mbk.id_mahasiswa,
    m.nim,
    mbk.id_komponen_biaya,
    mbk.id_tahun_akademik,
    mbk.tagihan,
    mbk.beasiswa,
    mbk.pembayaran,
    mbk.sisa,
    mbk.is_lunas,
    mbk.log_notes::text AS log_notes,
    mbk.created_at::text AS created_at,
    mbk.updated_at::text AS updated_at
FROM public.mahasiswa_biaya_kuliah mbk
LEFT JOIN public.mahasiswa m
    ON m.id = mbk.id_mahasiswa
WHERE mbk.deleted_at IS NULL
  AND mbk.id < :last_id
ORDER BY mbk.id DESC
LIMIT :limit
SQL);

            if ($statement === false) {
                throw new RuntimeException('Gagal menyiapkan query source mahasiswa_biaya_kuliah.');
            }

            if ($lastId !== null) {
                $statement->bindValue(':last_id', $lastId, PDO::PARAM_INT);
            }
            $statement->bindValue(':limit', $options->chunk, PDO::PARAM_INT);
            $statement->execute();
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

            if ($rows === [] || $rows === false) {
                break;
            }

            foreach ($rows as $row) {
                $lastId = (int) $row['id'];

                yield new MahasiswaBiayaKuliahSourceRow(
                    id: (int) $row['id'],
                    idMahasiswa: isset($row['id_mahasiswa']) ? (int) $row['id_mahasiswa'] : null,
                    nim: isset($row['nim']) ? (string) $row['nim'] : null,
                    idKomponenBiaya: (int) $row['id_komponen_biaya'],
                    idTahunAkademik: (int) $row['id_tahun_akademik'],
                    tagihan: (int) $row['tagihan'],
                    beasiswa: isset($row['beasiswa']) ? (int) $row['beasiswa'] : null,
                    pembayaran: isset($row['pembayaran']) ? (int) $row['pembayaran'] : null,
                    sisa: isset($row['sisa']) ? (int) $row['sisa'] : null,
                    isLunas: isset($row['is_lunas']) ? (bool) $row['is_lunas'] : null,
                    logNotes: $this->decodeJson($row['log_notes'] ?? null),
                    createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
                    updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
                );
            }

            if (count($rows) < $options->chunk) {
                break;
            }
        }
    }

    private function pdo(CopyMahasiswaBiayaKuliahOptions $options): PDO
    {
        return new PDO(
            sprintf(
                'pgsql:host=%s;port=%d;dbname=%s',
                $options->sourceHost,
                $options->sourcePort,
                $options->sourceDatabase
            ),
            $options->sourceUsername,
            $options->sourcePassword,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
