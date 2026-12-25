<?php

namespace App\Modules\Akademik\Domain\Support\Perwalian;

final class VwDosenWaliInformasiSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'id' => [
            'target' => 'id',
            'mode' => 'exact',
        ],
        'id_dosen' => [
            'target' => 'id_dosen',
            'mode' => 'exact',
        ],
        'nip' => [
            'target' => 'nip',
            'mode' => 'text',
        ],
        'nidn' => [
            'target' => 'nidn',
            'mode' => 'text',
        ],
        'gelar_depan' => [
            'target' => 'gelar_depan',
            'mode' => 'text',
        ],
        'gelar_belakang' => [
            'target' => 'gelar_belakang',
            'mode' => 'text',
        ],
        'nama_dosen' => [
            'target' => 'nama_dosen',
            'mode' => 'text',
        ],
        'nama_panggilan' => [
            'target' => 'nama_panggilan',
            'mode' => 'text',
        ],
        'tempat_lahir' => [
            'target' => 'tempat_lahir',
            'mode' => 'text',
        ],
        'tgl_lahir' => [
            'target' => 'tgl_lahir',
            'mode' => 'exact',
        ],
        'gender' => [
            'target' => 'gender',
            'mode' => 'text',
        ],
        'email' => [
            'target' => 'email',
            'mode' => 'text',
        ],
        'whatsapp' => [
            'target' => 'whatsapp',
            'mode' => 'text',
        ],
        'alamat' => [
            'target' => 'alamat',
            'mode' => 'text',
        ],
        'id_photo' => [
            'target' => 'id_photo',
            'mode' => 'exact',
        ],
        'status_dosen' => [
            'target' => 'status_dosen',
            'mode' => 'text',
        ],
        'unit_kerja' => [
            'target' => 'unit_kerja',
            'mode' => 'text',
        ],
        'jabatan_fungsional' => [
            'target' => 'jabatan_fungsional',
            'mode' => 'text',
        ],
        'jumlah_perwalian' => [
            'target' => 'jumlah_perwalian',
            'mode' => 'exact',
        ],
        'jumlah_program_studi' => [
            'target' => 'jumlah_program_studi',
            'mode' => 'exact',
        ],
        'program_studi' => [
            'target' => 'program_studi',
            'mode' => 'exact',
        ],

    ];

    /**
     * @return array<string, array{target:string, mode:string}>
     */
    public static function searchableMap(): array
    {
        return self::SEARCHABLE_MAP;
    }

    /**
     * @return list<string>
     */
    public static function searchableKeys(): array
    {
        return array_keys(self::SEARCHABLE_MAP);
    }
}
