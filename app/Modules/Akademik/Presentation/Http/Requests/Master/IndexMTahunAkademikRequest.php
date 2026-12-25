<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\IndexMTahunAkademikData;
use App\Modules\Akademik\Domain\Support\Master\MTahunAkademikSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexMTahunAkademikRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'tahun_1',
        'tahun_2',
        'jenis',
        'is_active',
        'id_feeder',
        'start_date',
        'end_date',
    ];

    private const RANGE_FIELD_RULES = [
        'tahun_1' => ['sometimes', 'nullable', 'integer'],
        'tahun_2' => ['sometimes', 'nullable', 'integer'],
        'start_date' => ['sometimes', 'nullable', 'date'],
        'end_date' => ['sometimes', 'nullable', 'date'],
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
            'tahun_1' => ['sometimes', 'nullable', 'integer'],
            'tahun_2' => ['sometimes', 'nullable', 'integer'],
            'jenis' => ['sometimes', 'nullable'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'search_tahun_1' => ['sometimes', 'nullable', 'integer'],
            'search_tahun_2' => ['sometimes', 'nullable', 'integer'],
            'search_jenis' => ['sometimes', 'nullable'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_start_date' => ['sometimes', 'nullable', 'date'],
            'search_end_date' => ['sometimes', 'nullable', 'date'],
            'search_from_tahun_1' => ['sometimes', 'nullable', 'integer'],
            'search_to_tahun_1' => ['sometimes', 'nullable', 'integer'],
            'search_from_tahun_2' => ['sometimes', 'nullable', 'integer'],
            'search_to_tahun_2' => ['sometimes', 'nullable', 'integer'],
            'search_from_start_date' => ['sometimes', 'nullable', 'date'],
            'search_to_start_date' => ['sometimes', 'nullable', 'date'],
            'search_from_end_date' => ['sometimes', 'nullable', 'date'],
            'search_to_end_date' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMTahunAkademikData
    {
        return new IndexMTahunAkademikData(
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

        foreach (MTahunAkademikSearchCatalog::searchableKeys() as $field) {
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