<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeCpmkData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCpmkSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexObeCpmkRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_kurikulum_matkul',
        'mKurikulumId',
        'kode',
        'deskripsi',
        'indikator',
        'bobot_cpl',
        'urutan',
        'is_active',
    ];

    private const RANGE_FIELD_RULES = [
        'id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
        'bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
        'urutan' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_active',
            'search_is_active',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'mKurikulumId' => ['sometimes', 'nullable', 'integer'],
            'kode' => ['sometimes', 'nullable', 'string', 'max:30'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'indikator' => ['sometimes', 'nullable', 'string', 'max:500'],
            'bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
            'urutan' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_kode' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'search_indikator' => ['sometimes', 'nullable', 'string', 'max:500'],
            'search_bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
            'search_urutan' => ['sometimes', 'nullable', 'integer'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
            'search_to_bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
            'search_from_urutan' => ['sometimes', 'nullable', 'integer'],
            'search_to_urutan' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeCpmkData
    {
        return new IndexObeCpmkData(
            filters: $this->resolvedFilters(),
            search: $this->validated('search', null),
            page: (int) $this->validated('page', 1),
            perPage: (int) $this->validated('per_page', 15),
            sortBy: $this->validated('sort_by', null),
            sortDirection: $this->validated('sort_direction', $this->validated('sort_order', null)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        $filters = [];

        foreach (self::FILTERABLE_FIELDS as $field) {
            $value = $this->validated($field, null);

            if ($value !== null && $value !== '') {
                $filters[$field] = $value;
            }
        }

        foreach (ObeCpmkSearchCatalog::searchableKeys() as $field) {
            $value = $this->validated('search_'.$field, null);

            if ($value !== null && $value !== '' && $value !== []) {
                $filters[$field] = ['search' => $value];
            }
        }

        foreach (array_keys(self::RANGE_FIELD_RULES) as $field) {
            $from = $this->validated('search_from_'.$field, null);
            $to = $this->validated('search_to_'.$field, null);

            if ($from === null && $to === null) {
                continue;
            }

            $filters[$field] = array_filter([
                'from' => $from,
                'to' => $to,
            ], static fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return $filters;
    }
}
