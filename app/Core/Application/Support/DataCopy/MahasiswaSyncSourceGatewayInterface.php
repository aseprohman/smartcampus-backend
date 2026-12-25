<?php

namespace App\Core\Application\Support\DataCopy;

interface MahasiswaSyncSourceGatewayInterface
{
    public function countRows(string $table, CopyMahasiswaOptions $options): int;

    /**
     * @return iterable<int, array<string, mixed>>
     */
    public function iterateRows(string $table, CopyMahasiswaOptions $options): iterable;

    /**
     * @return array<string, array{nullable:bool}>
     */
    public function getColumnMetadata(string $table, CopyMahasiswaOptions $options): array;

    /**
     * @param array<int, int> $ids
     * @return array<int, array{tahun_1:int, tahun_2:int, is_ganjil:bool, is_genap:bool}>
     */
    public function getTahunAkademikRowsByIds(array $ids, CopyMahasiswaOptions $options): array;
}
