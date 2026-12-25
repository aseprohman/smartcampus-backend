<?php

namespace App\Core\Application\Support\DataCopy;

interface MahasiswaBiayaKuliahSourceReaderInterface
{
    public function countActiveRows(CopyMahasiswaBiayaKuliahOptions $options): int;

    /**
     * @return iterable<int, MahasiswaBiayaKuliahSourceRow>
     */
    public function iterateActiveRows(CopyMahasiswaBiayaKuliahOptions $options): iterable;
}
