<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\CopyMahasiswaPembayaranOptions;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranDetailSourceRow;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranHeaderSourceRow;
use App\Core\Application\Support\DataCopy\MahasiswaPembayaranSourceReaderInterface;

final class FakeMahasiswaPembayaranSourceReader implements MahasiswaPembayaranSourceReaderInterface
{
    /**
     * @param array<int, MahasiswaPembayaranHeaderSourceRow> $headerRows
     * @param array<int, MahasiswaPembayaranDetailSourceRow> $detailRows
     */
    public function __construct(
        private readonly array $headerRows,
        private readonly array $detailRows,
    ) {}

    public function countActiveHeaderRows(CopyMahasiswaPembayaranOptions $options): int
    {
        return count($this->headerRows);
    }

    public function countActiveDetailRows(CopyMahasiswaPembayaranOptions $options): int
    {
        return count($this->detailRows);
    }

    public function iterateActiveHeaderRows(CopyMahasiswaPembayaranOptions $options): iterable
    {
        yield from $this->headerRows;
    }

    public function iterateActiveDetailRows(CopyMahasiswaPembayaranOptions $options): iterable
    {
        yield from $this->detailRows;
    }
}
