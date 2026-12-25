<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\KRS;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class ResumeStudiAngkatanResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        $nullableInteger = ['type' => ['integer', 'null']];
        $nullableNumber = ['type' => ['number', 'null']];
        $nullableString = ['type' => ['string', 'null']];

        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string'],
                'id_prodi' => $nullableInteger,
                'kode_prodi' => $nullableString,
                'prodi' => $nullableString,
                'id_periode_masuk' => $nullableInteger,
                'tahun_angkatan' => $nullableInteger,
                'angkatan' => $nullableString,
                'id_prodi_kelas' => $nullableInteger,
                'prodi_kelas' => $nullableString,
                'jumlah_mahasiswa' => $nullableInteger,
                'jumlah_aktif' => $nullableInteger,
                'jumlah_nonaktif' => $nullableInteger,
                'jumlah_lulus' => $nullableInteger,
                'jumlah_keluar' => $nullableInteger,
                'persentase_aktif' => $nullableNumber,
                'persentase_nonaktif' => $nullableNumber,
                'persentase_lulus' => $nullableNumber,
                'persentase_keluar' => $nullableNumber,
            ],
            'required' => [
                'id', 'id_prodi', 'kode_prodi', 'prodi', 'id_periode_masuk',
                'tahun_angkatan', 'angkatan', 'id_prodi_kelas', 'prodi_kelas',
                'jumlah_mahasiswa', 'jumlah_aktif', 'jumlah_nonaktif', 'jumlah_lulus',
                'jumlah_keluar', 'persentase_aktif', 'persentase_nonaktif',
                'persentase_lulus', 'persentase_keluar',
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => implode('-', [
                $this->resource->id_prodi,
                $this->resource->id_periode_masuk,
                $this->resource->id_prodi_kelas ?? 0,
            ]),
            ...$this->resource->only([
                'id_prodi', 'kode_prodi', 'prodi', 'id_periode_masuk',
                'tahun_angkatan', 'angkatan', 'id_prodi_kelas', 'prodi_kelas',
                'jumlah_mahasiswa', 'jumlah_aktif', 'jumlah_nonaktif', 'jumlah_lulus',
                'jumlah_keluar', 'persentase_aktif', 'persentase_nonaktif',
                'persentase_lulus', 'persentase_keluar',
            ]),
        ];
    }
}
