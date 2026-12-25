<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexMKurikulumMatkulData;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumMatkulSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexMKurikulumMatkulRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_kurikulum',
        'id_matkul',
        'kode_matkul',
        'nama_matkul',
        'semester',
        'info',
        'is_upload',
    ];

    private const RANGE_FIELD_RULES = [
        'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'semester' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_upload',
            'search_is_upload',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_kode_matkul' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_nama_matkul' => ['sometimes', 'nullable', 'string', 'max:100'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_semester' => ['sometimes', 'nullable', 'integer'],
            'search_info' => ['sometimes', 'nullable', 'array'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_semester' => ['sometimes', 'nullable', 'integer'],
            'search_to_semester' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMKurikulumMatkulData
    {
        return new IndexMKurikulumMatkulData(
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

        foreach (MKurikulumMatkulSearchCatalog::searchableKeys() as $field) {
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
