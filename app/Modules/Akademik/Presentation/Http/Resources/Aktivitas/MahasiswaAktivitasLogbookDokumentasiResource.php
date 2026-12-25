<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitasLogbookDokumentasiResource extends BaseJsonResource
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
                'id_mahasiswa_aktivitas_logbook' => $integer,
                'id_file' => $integer,
                'nama_file' => $string,
                'tipe_file' => $string,
                'ukuran_file' => $integer,
                'file_preview' => $string,
                'created_at' => $dateTime,
                'updated_at' => $dateTime,
                'deleted_at' => $dateTime,
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        $file = $this->resource->file;

        return [
            'id' => $this->resource->id,
            'id_mahasiswa_aktivitas_logbook' => $this->resource->id_mahasiswa_aktivitas_logbook,
            'id_file' => $this->resource->id_file,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'nama_file' => $file?->description ?: $file?->file_src,
            'tipe_file' => $file?->file_type,
            'ukuran_file' => $file?->file_size,
            'file_preview' => $file?->file_preview,
        ];
    }
}
