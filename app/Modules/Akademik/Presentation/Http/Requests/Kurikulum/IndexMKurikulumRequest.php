<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexMKurikulumData;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexMKurikulumRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_prodi',
        'kurikulum',
        'tahun',
        'studi_ideal',
        'studi_max',
        'info',
        'is_active',
        'sks_wajib',
        'sks_pilihan',
        'sks_lulus',
        'id_feeder',
        'mulai_berlaku',
    ];

    private const RANGE_FIELD_RULES = [
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'tahun' => ['sometimes', 'nullable', 'integer'],
        'studi_ideal' => ['sometimes', 'nullable', 'integer'],
        'studi_max' => ['sometimes', 'nullable', 'integer'],
        'sks_wajib' => ['sometimes', 'nullable', 'integer'],
        'sks_pilihan' => ['sometimes', 'nullable', 'integer'],
        'sks_lulus' => ['sometimes', 'nullable', 'integer'],
        'mulai_berlaku' => ['sometimes', 'nullable', 'date'],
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
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tahun' => ['sometimes', 'nullable', 'integer'],
            'studi_ideal' => ['sometimes', 'nullable', 'integer'],
            'studi_max' => ['sometimes', 'nullable', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'sks_wajib' => ['sometimes', 'nullable', 'integer'],
            'sks_pilihan' => ['sometimes', 'nullable', 'integer'],
            'sks_lulus' => ['sometimes', 'nullable', 'integer'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'mulai_berlaku' => ['sometimes', 'nullable', 'date'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_tahun' => ['sometimes', 'nullable', 'integer'],
            'search_studi_ideal' => ['sometimes', 'nullable', 'integer'],
            'search_studi_max' => ['sometimes', 'nullable', 'integer'],
            'search_info' => ['sometimes', 'nullable', 'array'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_sks_wajib' => ['sometimes', 'nullable', 'integer'],
            'search_sks_pilihan' => ['sometimes', 'nullable', 'integer'],
            'search_sks_lulus' => ['sometimes', 'nullable', 'integer'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_mulai_berlaku' => ['sometimes', 'nullable', 'date'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_tahun' => ['sometimes', 'nullable', 'integer'],
            'search_to_tahun' => ['sometimes', 'nullable', 'integer'],
            'search_from_studi_ideal' => ['sometimes', 'nullable', 'integer'],
            'search_to_studi_ideal' => ['sometimes', 'nullable', 'integer'],
            'search_from_studi_max' => ['sometimes', 'nullable', 'integer'],
            'search_to_studi_max' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_wajib' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_wajib' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_pilihan' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_pilihan' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_lulus' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_lulus' => ['sometimes', 'nullable', 'integer'],
            'search_from_mulai_berlaku' => ['sometimes', 'nullable', 'date'],
            'search_to_mulai_berlaku' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMKurikulumData
    {
        return new IndexMKurikulumData(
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

        foreach (MKurikulumSearchCatalog::searchableKeys() as $field) {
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