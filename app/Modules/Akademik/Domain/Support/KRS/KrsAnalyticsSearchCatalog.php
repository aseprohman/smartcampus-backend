<?php

namespace App\Modules\Akademik\Domain\Support\KRS;

final class KrsAnalyticsSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id_mahasiswa' => ['target' => 'id_mahasiswa', 'mode' => 'exact'],
        'id_prodi' => ['target' => 'id_prodi', 'mode' => 'exact'],
        'id_prodi_kelas' => ['target' => 'id_prodi_kelas', 'mode' => 'exact'],
        'id_periode_masuk' => ['target' => 'id_periode_masuk', 'mode' => 'exact'],
        'id_tahun_akademik' => ['target' => 'id_tahun_akademik', 'mode' => 'exact'],
        'nim' => ['target' => 'nim', 'mode' => 'text'],
        'nama' => ['target' => 'nama', 'mode' => 'text'],
    ];

    /** @return array<string, array{target:string, mode:string}> */
    public static function searchableMap(): array
    {
        return self::SEARCHABLE_MAP;
    }

    /** @return list<string> */
    public static function searchableKeys(): array
    {
        return array_keys(self::SEARCHABLE_MAP);
    }
}
