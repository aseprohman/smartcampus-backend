<?php

// Generated baseline customized by backend-builder; reconcile changes before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\IndexMAgendaAkademikData;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMAgendaAkademikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'agenda_akademik' => ['sometimes', 'nullable', 'string', 'max:100'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'ordering' => ['sometimes', 'nullable', 'integer'],
            'id_kategori_agenda' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'keycode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMAgendaAkademikData
    {
        return new IndexMAgendaAkademikData(
            filters: [
            'agenda_akademik' => $this->validated('agenda_akademik', null),
            'keterangan' => $this->validated('keterangan', null),
            'ordering' => $this->validated('ordering', null),
            'id_kategori_agenda' => $this->validated('id_kategori_agenda', null),
            'is_active' => $this->validated('is_active', null),
            'keycode' => $this->validated('keycode', null),
            ],
            search: $this->validated('search', null),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by', null),
            sortDirection: $this->validated('sort_direction', $this->validated('sort_order')),
        );
    }
}
