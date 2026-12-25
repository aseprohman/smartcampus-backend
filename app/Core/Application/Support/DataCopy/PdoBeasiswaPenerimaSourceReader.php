<?php

namespace App\Core\Application\Support\DataCopy;

use PDO;
use RuntimeException;

final class PdoBeasiswaPenerimaSourceReader implements BeasiswaPenerimaSourceReaderInterface
{
    public function countActiveHeaderRows(CopyBeasiswaPenerimaOptions $options): int
    {
        $statement = $this->pdo($options)->query(
            'SELECT count(*) FROM public.beasiswa_penerima WHERE deleted_at IS NULL'
        );

        if ($statement === false) {
            throw new RuntimeException('Gagal menghitung source beasiswa_penerima.');
        }

        return (int) $statement->fetchColumn();
    }

    public function countActiveDetailRows(CopyBeasiswaPenerimaOptions $options): int
    {
        $statement = $this->pdo($options)->query(
            'SELECT count(*) FROM public.beasiswa_penerima_komponen WHERE deleted_at IS NULL'
        );

        if ($statement === false) {
            throw new RuntimeException('Gagal menghitung source beasiswa_penerima_komponen.');
        }

        return (int) $statement->fetchColumn();
    }

    public function iterateActiveHeaderRows(CopyBeasiswaPenerimaOptions $options): iterable
    {
        $pdo = $this->pdo($options);
        $lastId = null;

        while (true) {
            $statement = $pdo->prepare($lastId === null ? <<<'SQL'
SELECT
    bp.id,
    bp.id_beasiswa,
    bp.id_mahasiswa,
    m.nim,
    bp.id_tahun_akademik,
    bp.jml_beasiswa,
    bp.nilai_nominal,
    bp.nilai_persentase,
    COALESCE(mb.is_persentase, false) AS is_persentase,
    bp.created_at::text AS created_at,
    bp.updated_at::text AS updated_at
FROM public.beasiswa_penerima bp
LEFT JOIN public.mahasiswa m
    ON m.id = bp.id_mahasiswa
LEFT JOIN public.m_beasiswa mb
    ON mb.id = bp.id_beasiswa
WHERE bp.deleted_at IS NULL
ORDER BY bp.id DESC
LIMIT :limit
SQL : <<<'SQL'
SELECT
    bp.id,
    bp.id_beasiswa,
    bp.id_mahasiswa,
    m.nim,
    bp.id_tahun_akademik,
    bp.jml_beasiswa,
    bp.nilai_nominal,
    bp.nilai_persentase,
    COALESCE(mb.is_persentase, false) AS is_persentase,
    bp.created_at::text AS created_at,
    bp.updated_at::text AS updated_at
FROM public.beasiswa_penerima bp
LEFT JOIN public.mahasiswa m
    ON m.id = bp.id_mahasiswa
LEFT JOIN public.m_beasiswa mb
    ON mb.id = bp.id_beasiswa
WHERE bp.deleted_at IS NULL
  AND bp.id < :last_id
ORDER BY bp.id DESC
LIMIT :limit
SQL);

            if ($statement === false) {
                throw new RuntimeException('Gagal menyiapkan query source beasiswa_penerima.');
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

                yield new BeasiswaPenerimaHeaderSourceRow(
                    id: (int) $row['id'],
                    idBeasiswa: isset($row['id_beasiswa']) ? (int) $row['id_beasiswa'] : null,
                    idMahasiswa: isset($row['id_mahasiswa']) ? (int) $row['id_mahasiswa'] : null,
                    nim: isset($row['nim']) ? (string) $row['nim'] : null,
                    idTahunAkademik: isset($row['id_tahun_akademik']) ? (int) $row['id_tahun_akademik'] : null,
                    jmlBeasiswa: isset($row['jml_beasiswa']) ? (int) $row['jml_beasiswa'] : null,
                    nilaiNominal: isset($row['nilai_nominal']) ? (int) $row['nilai_nominal'] : null,
                    nilaiPersentase: isset($row['nilai_persentase']) ? (int) $row['nilai_persentase'] : null,
                    isPersentase: (bool) $row['is_persentase'],
                    createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
                    updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
                );
            }

            if (count($rows) < $options->chunk) {
                break;
            }
        }
    }

    public function iterateActiveDetailRows(CopyBeasiswaPenerimaOptions $options): iterable
    {
        $pdo = $this->pdo($options);
        $lastId = null;

        while (true) {
            $statement = $pdo->prepare($lastId === null ? <<<'SQL'
SELECT
    bpk.id,
    bpk.id_beasiswa,
    bpk.id_komponen_biaya,
    bpk.id_tahun_akademik,
    bpk.id_mahasiswa,
    m.nim,
    bpk.jml_beasiswa,
    bpk.created_at::text AS created_at,
    bpk.updated_at::text AS updated_at
FROM public.beasiswa_penerima_komponen bpk
LEFT JOIN public.mahasiswa m
    ON m.id = bpk.id_mahasiswa
WHERE bpk.deleted_at IS NULL
ORDER BY bpk.id DESC
LIMIT :limit
SQL : <<<'SQL'
SELECT
    bpk.id,
    bpk.id_beasiswa,
    bpk.id_komponen_biaya,
    bpk.id_tahun_akademik,
    bpk.id_mahasiswa,
    m.nim,
    bpk.jml_beasiswa,
    bpk.created_at::text AS created_at,
    bpk.updated_at::text AS updated_at
FROM public.beasiswa_penerima_komponen bpk
LEFT JOIN public.mahasiswa m
    ON m.id = bpk.id_mahasiswa
WHERE bpk.deleted_at IS NULL
  AND bpk.id < :last_id
ORDER BY bpk.id DESC
LIMIT :limit
SQL);

            if ($statement === false) {
                throw new RuntimeException('Gagal menyiapkan query source beasiswa_penerima_komponen.');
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

                yield new BeasiswaPenerimaDetailSourceRow(
                    id: (int) $row['id'],
                    idBeasiswa: isset($row['id_beasiswa']) ? (int) $row['id_beasiswa'] : null,
                    idKomponenBiaya: isset($row['id_komponen_biaya']) ? (int) $row['id_komponen_biaya'] : null,
                    idTahunAkademik: isset($row['id_tahun_akademik']) ? (int) $row['id_tahun_akademik'] : null,
                    idMahasiswa: isset($row['id_mahasiswa']) ? (int) $row['id_mahasiswa'] : null,
                    nim: isset($row['nim']) ? (string) $row['nim'] : null,
                    jmlBeasiswa: isset($row['jml_beasiswa']) ? (int) $row['jml_beasiswa'] : null,
                    createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
                    updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
                );
            }

            if (count($rows) < $options->chunk) {
                break;
            }
        }
    }

    private function pdo(CopyBeasiswaPenerimaOptions $options): PDO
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
}

