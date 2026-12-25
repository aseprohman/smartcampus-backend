<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\KRS;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ResumeKrsSemesterResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        $nullableInteger = ['type' => ['integer', 'null']];
        $nullableNumber = ['type' => ['number', 'null']];
        $nullableString = ['type' => ['string', 'null']];
        $nullableDateTime = ['type' => ['string', 'null'], 'format' => 'date-time'];

        return [
            'type' => 'object',
            'properties' => [
                'id_krs_mahasiswa' => $nullableInteger,
                'id_mahasiswa' => $nullableInteger,
                'nim' => $nullableString,
                'nama' => $nullableString,
                'id_prodi' => $nullableInteger,
                'kode_prodi' => $nullableString,
                'prodi' => $nullableString,
                'id_prodi_kelas' => $nullableInteger,
                'prodi_kelas' => $nullableString,
                'id_tahun_akademik' => $nullableInteger,
                'tahun_akademik' => $nullableString,
                'status_krs' => $nullableString,
                'is_approve_krs' => ['type' => ['boolean', 'null']],
                'tgl_approve' => $nullableDateTime,
                'jumlah_mk_diajukan' => $nullableInteger,
                'jumlah_mk_approve' => $nullableInteger,
                'jumlah_mk_draft' => $nullableInteger,
                'jumlah_mk_reject' => $nullableInteger,
                'jumlah_sks_diajukan' => $nullableInteger,
                'jumlah_sks_approve' => $nullableInteger,
                'jumlah_sks_draft' => $nullableInteger,
                'jumlah_sks_reject' => $nullableInteger,
                'persentase_mk_approve' => $nullableNumber,
                'persentase_sks_approve' => $nullableNumber,
                'krs_created_at' => $nullableDateTime,
                'krs_updated_at' => $nullableDateTime,
            ],
            'required' => [
                'id_krs_mahasiswa', 'id_mahasiswa', 'nim', 'nama', 'id_prodi',
                'kode_prodi', 'prodi', 'id_prodi_kelas', 'prodi_kelas',
                'id_tahun_akademik', 'tahun_akademik', 'status_krs', 'is_approve_krs',
                'tgl_approve', 'jumlah_mk_diajukan', 'jumlah_mk_approve',
                'jumlah_mk_draft', 'jumlah_mk_reject', 'jumlah_sks_diajukan',
                'jumlah_sks_approve', 'jumlah_sks_draft', 'jumlah_sks_reject',
                'persentase_mk_approve', 'persentase_sks_approve',
                'krs_created_at', 'krs_updated_at',
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'id_krs_mahasiswa', 'id_mahasiswa', 'nim', 'nama',
            'id_prodi', 'kode_prodi', 'prodi', 'id_prodi_kelas', 'prodi_kelas',
            'id_tahun_akademik', 'tahun_akademik', 'status_krs', 'is_approve_krs',
            'tgl_approve', 'jumlah_mk_diajukan', 'jumlah_mk_approve',
            'jumlah_mk_draft', 'jumlah_mk_reject', 'jumlah_sks_diajukan',
            'jumlah_sks_approve', 'jumlah_sks_draft', 'jumlah_sks_reject',
            'persentase_mk_approve', 'persentase_sks_approve',
            'krs_created_at', 'krs_updated_at',
        ]);
    }
}
