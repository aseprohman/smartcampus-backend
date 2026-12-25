<?php

namespace App\Core\Application\Support\DataCopy;

use PDO;
use RuntimeException;

final class PdoMahasiswaPembayaranSourceReader implements MahasiswaPembayaranSourceReaderInterface
{
    public function countActiveHeaderRows(CopyMahasiswaPembayaranOptions $options): int
    {
        $statement = $this->pdo($options)->query(
            'SELECT count(*) FROM public.mahasiswa_biaya_pembayaran WHERE deleted_at IS NULL'
        );

        if ($statement === false) {
            throw new RuntimeException('Gagal menghitung source mahasiswa_biaya_pembayaran.');
        }

        return (int) $statement->fetchColumn();
    }

    public function countActiveDetailRows(CopyMahasiswaPembayaranOptions $options): int
    {
        $statement = $this->pdo($options)->query(
            'SELECT count(*) FROM public.mahasiswa_biaya_pembayaran_kombi WHERE deleted_at IS NULL'
        );

        if ($statement === false) {
            throw new RuntimeException('Gagal menghitung source mahasiswa_biaya_pembayaran_kombi.');
        }

        return (int) $statement->fetchColumn();
    }

    public function iterateActiveHeaderRows(CopyMahasiswaPembayaranOptions $options): iterable
    {
        $pdo = $this->pdo($options);
        $lastId = null;

        while (true) {
            $statement = $pdo->prepare($lastId === null ? <<<'SQL'
SELECT
    pbp.id,
    pbp.id_mahasiswa,
    m.nim,
    pbp.tgl_bayar::text AS tgl_bayar,
    pbp.id_metode_pembayaran,
    pbp.cara_bayar,
    pbp.jml_bayar,
    pbp.id_payment_vendor,
    pbp.transaction_id,
    pbp.id_payment_order,
    pbp.id_tahun_akademik,
    pbp.is_verifiy,
    pbp.is_voucher,
    pbp.log_edit::text AS log_edit,
    pbp.created_at::text AS created_at,
    pbp.updated_at::text AS updated_at
FROM public.mahasiswa_biaya_pembayaran pbp
LEFT JOIN public.mahasiswa m
    ON m.id = pbp.id_mahasiswa
WHERE pbp.deleted_at IS NULL
ORDER BY pbp.id DESC
LIMIT :limit
SQL : <<<'SQL'
SELECT
    pbp.id,
    pbp.id_mahasiswa,
    m.nim,
    pbp.tgl_bayar::text AS tgl_bayar,
    pbp.id_metode_pembayaran,
    pbp.cara_bayar,
    pbp.jml_bayar,
    pbp.id_payment_vendor,
    pbp.transaction_id,
    pbp.id_payment_order,
    pbp.id_tahun_akademik,
    pbp.is_verifiy,
    pbp.is_voucher,
    pbp.log_edit::text AS log_edit,
    pbp.created_at::text AS created_at,
    pbp.updated_at::text AS updated_at
FROM public.mahasiswa_biaya_pembayaran pbp
LEFT JOIN public.mahasiswa m
    ON m.id = pbp.id_mahasiswa
WHERE pbp.deleted_at IS NULL
  AND pbp.id < :last_id
ORDER BY pbp.id DESC
LIMIT :limit
SQL);

            if ($statement === false) {
                throw new RuntimeException('Gagal menyiapkan query source mahasiswa_biaya_pembayaran.');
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

                yield new MahasiswaPembayaranHeaderSourceRow(
                    id: (int) $row['id'],
                    idMahasiswa: isset($row['id_mahasiswa']) ? (int) $row['id_mahasiswa'] : null,
                    nim: isset($row['nim']) ? (string) $row['nim'] : null,
                    tglBayar: isset($row['tgl_bayar']) ? (string) $row['tgl_bayar'] : null,
                    idMetodePembayaran: isset($row['id_metode_pembayaran']) ? (int) $row['id_metode_pembayaran'] : null,
                    caraBayar: isset($row['cara_bayar']) ? (string) $row['cara_bayar'] : null,
                    jmlBayar: (int) $row['jml_bayar'],
                    idPaymentVendor: isset($row['id_payment_vendor']) ? (int) $row['id_payment_vendor'] : null,
                    transactionId: isset($row['transaction_id']) ? (string) $row['transaction_id'] : null,
                    idPaymentOrder: isset($row['id_payment_order']) ? (int) $row['id_payment_order'] : null,
                    idTahunAkademik: isset($row['id_tahun_akademik']) ? (int) $row['id_tahun_akademik'] : null,
                    isVerified: isset($row['is_verifiy']) ? (bool) $row['is_verifiy'] : null,
                    isVoucher: isset($row['is_voucher']) ? (bool) $row['is_voucher'] : null,
                    logEdit: $this->decodeJson($row['log_edit'] ?? null),
                    createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
                    updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
                );
            }

            if (count($rows) < $options->chunk) {
                break;
            }
        }
    }

    public function iterateActiveDetailRows(CopyMahasiswaPembayaranOptions $options): iterable
    {
        $pdo = $this->pdo($options);
        $lastId = null;

        while (true) {
            $statement = $pdo->prepare($lastId === null ? <<<'SQL'
SELECT
    pbpk.id,
    pbpk.id_mahasiswa_biaya_pembayaran,
    pbpk.id_mahasiswa_biaya_invoice_kombi,
    mbik.id_mahasiswa_biaya_kuliah,
    mbk.id_komponen_biaya,
    pbpk.jml_bayar,
    pbpk.created_at::text AS created_at,
    pbpk.updated_at::text AS updated_at
FROM public.mahasiswa_biaya_pembayaran_kombi pbpk
LEFT JOIN public.mahasiswa_biaya_invoice_kombi mbik
    ON mbik.id = pbpk.id_mahasiswa_biaya_invoice_kombi
LEFT JOIN public.mahasiswa_biaya_kuliah mbk
    ON mbk.id = mbik.id_mahasiswa_biaya_kuliah
WHERE pbpk.deleted_at IS NULL
ORDER BY pbpk.id DESC
LIMIT :limit
SQL : <<<'SQL'
SELECT
    pbpk.id,
    pbpk.id_mahasiswa_biaya_pembayaran,
    pbpk.id_mahasiswa_biaya_invoice_kombi,
    mbik.id_mahasiswa_biaya_kuliah,
    mbk.id_komponen_biaya,
    pbpk.jml_bayar,
    pbpk.created_at::text AS created_at,
    pbpk.updated_at::text AS updated_at
FROM public.mahasiswa_biaya_pembayaran_kombi pbpk
LEFT JOIN public.mahasiswa_biaya_invoice_kombi mbik
    ON mbik.id = pbpk.id_mahasiswa_biaya_invoice_kombi
LEFT JOIN public.mahasiswa_biaya_kuliah mbk
    ON mbk.id = mbik.id_mahasiswa_biaya_kuliah
WHERE pbpk.deleted_at IS NULL
  AND pbpk.id < :last_id
ORDER BY pbpk.id DESC
LIMIT :limit
SQL);

            if ($statement === false) {
                throw new RuntimeException('Gagal menyiapkan query source mahasiswa_biaya_pembayaran_kombi.');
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

                yield new MahasiswaPembayaranDetailSourceRow(
                    id: (int) $row['id'],
                    sourceHeaderId: (int) $row['id_mahasiswa_biaya_pembayaran'],
                    invoiceKombiId: isset($row['id_mahasiswa_biaya_invoice_kombi']) ? (int) $row['id_mahasiswa_biaya_invoice_kombi'] : null,
                    mahasiswaBiayaKuliahId: isset($row['id_mahasiswa_biaya_kuliah']) ? (int) $row['id_mahasiswa_biaya_kuliah'] : null,
                    idKomponenBiaya: isset($row['id_komponen_biaya']) ? (int) $row['id_komponen_biaya'] : null,
                    jmlBayar: (int) $row['jml_bayar'],
                    createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
                    updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
                );
            }

            if (count($rows) < $options->chunk) {
                break;
            }
        }
    }

    private function pdo(CopyMahasiswaPembayaranOptions $options): PDO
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
