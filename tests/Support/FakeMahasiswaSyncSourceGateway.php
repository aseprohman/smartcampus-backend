<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\CopyMahasiswaOptions;
use App\Core\Application\Support\DataCopy\MahasiswaSyncSourceGatewayInterface;

final class FakeMahasiswaSyncSourceGateway implements MahasiswaSyncSourceGatewayInterface
{
    /**
     * @param array<string, array<int, array<string, mixed>>> $rowsByTable
     * @param array<string, array<string, array{nullable:bool}>> $columnsByTable
     * @param array<int, array{tahun_1:int, tahun_2:int, is_ganjil:bool, is_genap:bool}> $tahunRows
     */
    public function __construct(
        private readonly array $rowsByTable = [],
        private readonly array $columnsByTable = [],
        private readonly array $tahunRows = [],
    ) {}

    public function countRows(string $table, CopyMahasiswaOptions $options): int
    {
        return count($this->rowsByTable[$table] ?? []);
    }

    public function iterateRows(string $table, CopyMahasiswaOptions $options): iterable
    {
        yield from $this->rowsByTable[$table] ?? [];
    }

    public function getColumnMetadata(string $table, CopyMahasiswaOptions $options): array
    {
        return $this->columnsByTable[$table] ?? [];
    }

    public function getTahunAkademikRowsByIds(array $ids, CopyMahasiswaOptions $options): array
    {
        return array_intersect_key($this->tahunRows, array_flip($ids));
    }
}
