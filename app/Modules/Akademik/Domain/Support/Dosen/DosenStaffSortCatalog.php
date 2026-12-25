<?php

namespace App\Modules\Akademik\Domain\Support\Dosen;

final class DosenStaffSortCatalog
{
    private const SORTABLE_MAP = [
        'id' => 'id',
        'nip' => 'nip',
        'nidn' => 'nidn',
        'id_status_dosen_staf' => 'id_status_dosen_staf',
        'id_ikatan_kerja' => 'id_ikatan_kerja',
        'id_pangkat_golongan' => 'id_pangkat_golongan',
        'id_jabatan_fungsional' => 'id_jabatan_fungsional',
        'id_jabatan_struktural' => 'id_jabatan_struktural',
        'id_hr_biodata' => 'id_hr_biodata',
        'is_dosen' => 'is_dosen',
        'id_unit_kerja' => 'id_unit_kerja',
        'keterangan' => 'keterangan',
        'gelar_depan' => 'gelar_depan',
        'gelar_belakang' => 'gelar_belakang',
        'tgl_masuk' => 'tgl_masuk',
        'id_feeder' => 'id_feeder',
        'nama_pasangan' => 'nama_pasangan',
        'nip_pasangan' => 'nip_pasangan',
        'id_pekerjaan_pasangan' => 'id_pekerjaan_pasangan',
        'nama_ibu' => 'nama_ibu',
        'id_registrasi' => 'id_registrasi',
        'is_external' => 'is_external',
        'created_at' => 'created_at',
        'updated_at' => 'updated_at',
        'deleted_at' => 'deleted_at',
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