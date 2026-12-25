<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenStaffSearchCatalog
{
    private const SEARCHABLE_MAP = [
        'nip' => [
            'target' => 'nip',
            'mode' => 'text',
        ],
        'nidn' => [
            'target' => 'nidn',
            'mode' => 'text',
        ],
        'id_status_dosen_staf' => [
            'target' => 'id_status_dosen_staf',
            'mode' => 'exact',
        ],
        'id_ikatan_kerja' => [
            'target' => 'id_ikatan_kerja',
            'mode' => 'exact',
        ],
        'id_pangkat_golongan' => [
            'target' => 'id_pangkat_golongan',
            'mode' => 'exact',
        ],
        'id_jabatan_fungsional' => [
            'target' => 'id_jabatan_fungsional',
            'mode' => 'exact',
        ],
        'id_jabatan_struktural' => [
            'target' => 'id_jabatan_struktural',
            'mode' => 'exact',
        ],
        'id_hr_biodata' => [
            'target' => 'id_hr_biodata',
            'mode' => 'exact',
        ],
        'is_dosen' => [
            'target' => 'is_dosen',
            'mode' => 'exact',
        ],
        'id_unit_kerja' => [
            'target' => 'id_unit_kerja',
            'mode' => 'exact',
        ],
        'keterangan' => [
            'target' => 'keterangan',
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
        'tgl_masuk' => [
            'target' => 'tgl_masuk',
            'mode' => 'exact',
        ],
        'id_feeder' => [
            'target' => 'id_feeder',
            'mode' => 'text',
        ],
        'nama_pasangan' => [
            'target' => 'nama_pasangan',
            'mode' => 'text',
        ],
        'nip_pasangan' => [
            'target' => 'nip_pasangan',
            'mode' => 'text',
        ],
        'id_pekerjaan_pasangan' => [
            'target' => 'id_pekerjaan_pasangan',
            'mode' => 'exact',
        ],
        'nama_ibu' => [
            'target' => 'nama_ibu',
            'mode' => 'text',
        ],
        'id_registrasi' => [
            'target' => 'id_registrasi',
            'mode' => 'text',
        ],
        'is_external' => [
            'target' => 'is_external',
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