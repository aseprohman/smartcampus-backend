<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kalender;

use App\Modules\Akademik\Application\DTO\Kalender\IndexKalenderAkademikData;
use App\Modules\Akademik\Domain\Support\Kalender\KalenderAkademikSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexKalenderAkademikRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'id_agenda_akademik' => ['sometimes', 'nullable', 'integer'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'periode_start' => ['sometimes', 'nullable', 'date'],
            'periode_end' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(KalenderAkademikSortCatalog::sortableKeys())],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toData(): IndexKalenderAkademikData
    {
        return new IndexKalenderAkademikData(
            filters: array_filter($this->safe()->only(['id_tahun_akademik', 'id_agenda_akademik', 'keterangan', 'periode_start', 'periode_end']), static fn ($value) => $value !== null && $value !== ''),
            search: $this->validated('search'),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by'),
            sortDirection: $this->validated('sort_direction', $this->validated('sort_order')),
        );
    }
}
