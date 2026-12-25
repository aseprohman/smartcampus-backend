<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitasPembimbingResource extends BaseJsonResource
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
                'id_pembimbing' => $integer,
                'nidn' => $string,
                'nama_pembimbing' => $string,
                'pembimbing_ke' => $integer,
                'id_kategori_kegiatan' => $integer,
                'kategori_kegiatan' => $string,
                'is_upload' => ['type' => ['boolean', 'null']],
                'id_feeder' => $string,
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
            'id_pembimbing' => $this->resource->id_pembimbing,
            'nidn' => $this->resource->pembimbing?->nidn,
            'nama_pembimbing' => $this->resource->pembimbing?->hrBiodata?->nama_lengkap,
            'pembimbing_ke' => $this->resource->pembimbing_ke,
            'id_kategori_kegiatan' => $this->resource->id_kategori_kegiatan,
            'kategori_kegiatan' => $this->resource->kategoriKegiatan?->jenis_aktivitas,
            'is_upload' => $this->resource->is_upload,
            'id_feeder' => $this->resource->id_feeder,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
