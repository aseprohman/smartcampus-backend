<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitasPersonelResource extends BaseJsonResource
{
    /** @return array<string, mixed> */
    public static function openApiSchema(): array
    {
        $integer = ['type' => ['integer', 'null']];
        $string = ['type' => ['string', 'null']];
        $dateTime = ['type' => ['string', 'null'], 'format' => 'date-time'];

        return [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'integer'],
                'id_mahasiswa_aktivitas' => $integer,
                'id_mahasiswa' => $integer,
                'nim' => $string,
                'nama_mahasiswa' => $string,
                'jenis_peran' => $integer,
                'id_feeder' => $string,
                'nama_jenis_peran' => $string,
                'id_anggota' => $string,
                'is_upload' => ['type' => ['boolean', 'null']],
                'created_at' => $dateTime,
                'updated_at' => $dateTime,
                'deleted_at' => $dateTime,
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_mahasiswa_aktivitas' => $this->resource->id_mahasiswa_aktivitas,
            'id_mahasiswa' => $this->resource->id_mahasiswa,
            'nim' => $this->resource->mahasiswa?->nim,
            'nama_mahasiswa' => $this->resource->mahasiswa?->hrBiodata?->nama_lengkap,
            'jenis_peran' => $this->resource->jenis_peran,
            'id_feeder' => $this->resource->id_feeder,
            'nama_jenis_peran' => $this->resource->nama_jenis_peran,
            'id_anggota' => $this->resource->id_anggota,
            'is_upload' => $this->resource->is_upload,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
