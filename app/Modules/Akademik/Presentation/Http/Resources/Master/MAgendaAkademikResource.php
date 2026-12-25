<?php

// Generated baseline customized by backend-builder; reconcile changes before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Resources\Master;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class MAgendaAkademikResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'agenda_akademik' => $this->resource->agenda_akademik,
            'keterangan' => $this->resource->keterangan,
            'ordering' => $this->resource->ordering,
            'id_kategori_agenda' => $this->resource->id_kategori_agenda,
            'kategori_agenda' => $this->resource->kategoriAgenda?->kategori_agenda,
            'is_active' => $this->resource->is_active,
            'keycode' => $this->resource->keycode,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'deleted_at' => $this->resource->deleted_at,
        ];
    }
}
