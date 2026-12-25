<?php

namespace App\Core\Application\Support\DataCopy;

use PDO;
use RuntimeException;

final class PdoMahasiswaSyncSourceGateway implements MahasiswaSyncSourceGatewayInterface
{
    public function countRows(string $table, CopyMahasiswaOptions $options): int
    {
        $statement = $this->pdo($options)->query(sprintf('SELECT count(*) FROM public.%s', $this->quoteIdentifier($table)));

        if ($statement === false) {
            throw new RuntimeException(sprintf('Gagal menghitung source table [%s].', $table));
        }

        return (int) $statement->fetchColumn();
    }

    public function iterateRows(string $table, CopyMahasiswaOptions $options): iterable
    {
        $pdo = $this->pdo($options);
        $table = $this->quoteIdentifier($table);
        $lastId = null;

        while (true) {
            $statement = $pdo->prepare($lastId === null
                ? sprintf('SELECT * FROM public.%s ORDER BY id ASC LIMIT :limit', $table)
                : sprintf('SELECT * FROM public.%s WHERE id > :last_id ORDER BY id ASC LIMIT :limit', $table));

            if ($statement === false) {
                throw new RuntimeException(sprintf('Gagal menyiapkan query source table [%s].', $table));
            }

            if ($lastId !== null) {
                $statement->bindValue(':last_id', $lastId, PDO::PARAM_INT);
            }

            $statement->bindValue(':limit', $options->chunk, PDO::PARAM_INT);
            $statement->execute();
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

            if (! is_array($rows) || $rows === []) {
                break;
            }

            foreach ($rows as $row) {
                $lastId = (int) ($row['id'] ?? 0);
                yield $row;
            }

            if (count($rows) < $options->chunk) {
                break;
            }
        }
    }

    public function getColumnMetadata(string $table, CopyMahasiswaOptions $options): array
    {
        $statement = $this->pdo($options)->prepare(<<<'SQL'
SELECT column_name, is_nullable
FROM information_schema.columns
WHERE table_schema = 'public'
  AND table_name = :table
ORDER BY ordinal_position
SQL);

        if ($statement === false) {
            throw new RuntimeException(sprintf('Gagal menyiapkan metadata source table [%s].', $table));
        }

        $statement->bindValue(':table', $table);
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $metadata = [];

        foreach ($rows ?: [] as $row) {
            $metadata[(string) $row['column_name']] = [
                'nullable' => strtoupper((string) $row['is_nullable']) === 'YES',
            ];
        }

        return $metadata;
    }

    public function getTahunAkademikRowsByIds(array $ids, CopyMahasiswaOptions $options): array
    {
        $ids = array_values(array_unique(array_map(static fn (int $id): int => $id, $ids)));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->pdo($options)->prepare(sprintf(
            'SELECT id, tahun_1, tahun_2, is_ganjil, is_genap FROM public.m_tahun_akademik WHERE id IN (%s)',
            $placeholders
        ));

        if ($statement === false) {
            throw new RuntimeException('Gagal menyiapkan query source m_tahun_akademik.');
        }

        $statement->execute($ids);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows ?: [] as $row) {
            $result[(int) $row['id']] = [
                'tahun_1' => (int) $row['tahun_1'],
                'tahun_2' => (int) $row['tahun_2'],
                'is_ganjil' => (bool) $row['is_ganjil'],
                'is_genap' => (bool) $row['is_genap'],
            ];
        }

        return $result;
    }

    private function pdo(CopyMahasiswaOptions $options): PDO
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

    private function quoteIdentifier(string $value): string
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $value) !== 1) {
            throw new RuntimeException(sprintf('Nama table source tidak valid [%s].', $value));
        }

        return '"' . $value . '"';
    }
}
