<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Aktivitas;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MahasiswaAktivitasLaporanResource extends BaseJsonResource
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
                'tanggal' => ['type' => ['string', 'null'], 'format' => 'date'],
                'is_akhir' => ['type' => ['boolean', 'null']],
                'datas' => ['type' => ['object', 'array', 'null']],
                'id_file_laporan' => $integer,
                'nama_file_laporan' => $string,
                'tipe_file_laporan' => $string,
                'ukuran_file_laporan' => $integer,
                'file_laporan_preview' => $string,
                'is_approve_mentor' => ['type' => ['boolean', 'null']],
                'is_approve_pembimbing' => ['type' => ['boolean', 'null']],
                'notes' => $string,
                'created_by' => $string,
                'created_at' => $dateTime,
                'updated_at' => $dateTime,
                'deleted_at' => $dateTime,
            ],
            'additionalProperties' => false,
        ];
    }

    public function toArray(Request $request): array
    {
        $file = $this->resource->fileLaporan;

        return [
            'id' => $this->resource->id,
            'id_mahasiswa_aktivitas' => $this->resource->id_mahasiswa_aktivitas,
            'tanggal' => $this->resource->tanggal,
            'is_akhir' => $this->resource->is_akhir,
            'datas' => $this->resource->datas,
            'id_file_laporan' => $this->resource->id_file_laporan,
            'is_approve_mentor' => $this->resource->is_approve_mentor,
            'is_approve_pembimbing' => $this->resource->is_approve_pembimbing,
            'notes' => $this->resource->notes,
            'created_by' => $this->resource->created_by,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
            'nama_file_laporan' => $file?->description ?: $file?->file_src,
            'tipe_file_laporan' => $file?->file_type,
            'ukuran_file_laporan' => $file?->file_size,
            'file_laporan_preview' => $file?->file_preview,
        ];
    }
}
