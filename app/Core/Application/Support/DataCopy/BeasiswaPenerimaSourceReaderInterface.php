<?php

namespace App\Core\Application\Support\DataCopy;

interface BeasiswaPenerimaSourceReaderInterface
{
    public function countActiveHeaderRows(CopyBeasiswaPenerimaOptions $options): int;

    public function countActiveDetailRows(CopyBeasiswaPenerimaOptions $options): int;

    public function iterateActiveHeaderRows(CopyBeasiswaPenerimaOptions $options): iterable;

    public function iterateActiveDetailRows(CopyBeasiswaPenerimaOptions $options): iterable;
}

