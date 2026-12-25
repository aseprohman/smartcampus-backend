<?php

namespace App\Modules\Akademik\Domain\Support\Kalender;

final class KalenderAkademikSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_tahun_akademik' => 'id_tahun_akademik',
        'tahun_akademik' => 'tahunAkademik.tahun_1',
        'semester' => 'tahunAkademik.jenis',
        'id_agenda_akademik' => 'id_agenda_akademik',
        'agenda_akademik' => 'agendaAkademik.agenda_akademik',
        'kategori_agenda' => 'agendaAkademik.kategoriAgenda.kategori_agenda',
        'keterangan' => 'keterangan',
        'periode_start' => 'periode_start',
        'periode_end' => 'periode_end',
        'nama_file' => 'fileDokumen.file_src',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
    ];

    public static function sortableMap(): array
    {
        return self::SORTABLE_MAP;
    }

    public static function sortableKeys(): array
    {
        return array_keys(self::SORTABLE_MAP);
    }
}
