<?php

namespace App\Modules\Akademik\Presentation\Http\Resources\Kalender;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class KalenderAkademikResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_tahun_akademik' => $this->resource->id_tahun_akademik,
            'tahun_akademik' => $this->resource->tahunAkademik?->label,
            'semester' => $this->resource->tahunAkademik?->jenis,
            'id_agenda_akademik' => $this->resource->id_agenda_akademik,
            'agenda_akademik' => $this->resource->agendaAkademik?->agenda_akademik,
            'id_kategori_agenda' => $this->resource->agendaAkademik?->id_kategori_agenda,
            'kategori_agenda' => $this->resource->agendaAkademik?->kategoriAgenda?->kategori_agenda,
            'keterangan' => $this->resource->keterangan,
            'periode_start' => $this->resource->periode_start?->format('Y-m-d'),
            'periode_end' => $this->resource->periode_end?->format('Y-m-d'),
            'id_file_dokumen' => $this->resource->id_file_dokumen,
            'nama_file' => $this->resource->fileDokumen?->file_src,
            'file_preview' => $this->resource->fileDokumen?->file_preview,
            'file_type' => $this->resource->fileDokumen?->file_type,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
        ];
    }
}
