<?php

namespace App\Modules\Akademik\Domain\Support\Perwalian;

final class VwDosenWaliInformasiSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'id_dosen' => 'id_dosen',
        'nip' => 'nip',
        'nidn' => 'nidn',
        'gelar_depan' => 'gelar_depan',
        'gelar_belakang' => 'gelar_belakang',
        'nama_dosen' => 'nama_dosen',
        'nama_panggilan' => 'nama_panggilan',
        'tempat_lahir' => 'tempat_lahir',
        'tgl_lahir' => 'tgl_lahir',
        'gender' => 'gender',
        'email' => 'email',
        'whatsapp' => 'whatsapp',
        'alamat' => 'alamat',
        'id_photo' => 'id_photo',
        'status_dosen' => 'status_dosen',
        'unit_kerja' => 'unit_kerja',
        'jabatan_fungsional' => 'jabatan_fungsional',
        'jumlah_perwalian' => 'jumlah_perwalian',
        'jumlah_program_studi' => 'jumlah_program_studi',

    ];

    /**
     * @return array<string, string>
     */
    public static function sortableMap(): array
    {
        return self::SORTABLE_MAP;
    }

    /**
     * @return list<string>
     */
    public static function sortableKeys(): array
    {
        return array_keys(self::SORTABLE_MAP);
    }
}
