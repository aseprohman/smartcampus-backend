<?php

// Generated baseline customized by backend-builder; reconcile changes before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\IndexMKategoriAgendaData;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMKategoriAgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori_agenda' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMKategoriAgendaData
    {
        return new IndexMKategoriAgendaData(
            filters: [
            'kategori_agenda' => $this->validated('kategori_agenda', null),
            'is_active' => $this->validated('is_active', null),
            ],
            search: $this->validated('search', null),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by', null),
            sortDirection: $this->validated('sort_direction', $this->validated('sort_order')),
        );
    }
}
