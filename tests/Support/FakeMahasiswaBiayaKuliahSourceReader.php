<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\CopyMahasiswaBiayaKuliahOptions;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahSourceReaderInterface;
use App\Core\Application\Support\DataCopy\MahasiswaBiayaKuliahSourceRow;

final class FakeMahasiswaBiayaKuliahSourceReader implements MahasiswaBiayaKuliahSourceReaderInterface
{
    /**
     * @param array<int, MahasiswaBiayaKuliahSourceRow> $rows
     */
    public function __construct(
        private readonly array $rows,
    ) {}

    public function countActiveRows(CopyMahasiswaBiayaKuliahOptions $options): int
    {
        return count($this->rows);
    }

    public function iterateActiveRows(CopyMahasiswaBiayaKuliahOptions $options): iterable
    {
        yield from $this->rows;
    }
}
