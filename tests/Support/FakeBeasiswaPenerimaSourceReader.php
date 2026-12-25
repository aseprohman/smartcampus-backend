<?php

namespace Tests\Support;

use App\Core\Application\Support\DataCopy\BeasiswaPenerimaDetailSourceRow;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaHeaderSourceRow;
use App\Core\Application\Support\DataCopy\BeasiswaPenerimaSourceReaderInterface;
use App\Core\Application\Support\DataCopy\CopyBeasiswaPenerimaOptions;

final class FakeBeasiswaPenerimaSourceReader implements BeasiswaPenerimaSourceReaderInterface
{
    /**
     * @param array<int, BeasiswaPenerimaHeaderSourceRow> $headerRows
     * @param array<int, BeasiswaPenerimaDetailSourceRow> $detailRows
     */
    public function __construct(
        private readonly array $headerRows,
        private readonly array $detailRows,
    ) {}

    public function countActiveHeaderRows(CopyBeasiswaPenerimaOptions $options): int
    {
        return count($this->headerRows);
    }

    public function countActiveDetailRows(CopyBeasiswaPenerimaOptions $options): int
    {
        return count($this->detailRows);
    }

    public function iterateActiveHeaderRows(CopyBeasiswaPenerimaOptions $options): iterable
    {
        yield from $this->headerRows;
    }

    public function iterateActiveDetailRows(CopyBeasiswaPenerimaOptions $options): iterable
    {
        yield from $this->detailRows;
    }
}

