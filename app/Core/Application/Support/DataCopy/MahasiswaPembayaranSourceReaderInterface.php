<?php

namespace App\Core\Application\Support\DataCopy;

interface MahasiswaPembayaranSourceReaderInterface
{
    public function countActiveHeaderRows(CopyMahasiswaPembayaranOptions $options): int;

    public function countActiveDetailRows(CopyMahasiswaPembayaranOptions $options): int;

    /**
     * @return iterable<int, MahasiswaPembayaranHeaderSourceRow>
     */
    public function iterateActiveHeaderRows(CopyMahasiswaPembayaranOptions $options): iterable;

    /**
     * @return iterable<int, MahasiswaPembayaranDetailSourceRow>
     */
    public function iterateActiveDetailRows(CopyMahasiswaPembayaranOptions $options): iterable;
}
