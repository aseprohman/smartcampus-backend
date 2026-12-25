<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Domain\Support\Kurikulum\VwKurikulumSummarySemesterSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwKurikulumSummarySemesterSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


final class SummaryKurikulumSemesterRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_kurikulum',
        'kurikulum',
        'id_prodi',
        'prodi',
        'semester',
        'jumlah_matkul',
        'total_sks',
        'total_sks_teori',
        'total_sks_praktikum',
        'total_sks_praktikum_lapangan',
        'total_sks_simulasi',
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'jumlah_matkul' => ['sometimes', 'nullable', 'integer'],
            'total_sks' => ['sometimes', 'nullable', 'integer'],
            'total_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'total_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'total_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'total_sks_simulasi' => ['sometimes', 'nullable', 'integer'],

            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_semester' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_total_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'search_total_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'search_total_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'search_total_sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_semester' => ['sometimes', 'nullable', 'integer'],
            'search_to_semester' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_total_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'search_from_total_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'search_from_total_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_total_sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks_simulasi' => ['sometimes', 'nullable', 'integer'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwKurikulumSummarySemesterSortCatalog::sortableKeys())],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toCriteria(): array
    {
        return [
            'filters' => $this->resolvedFilters(),
            'search' => $this->validated('search', null),
            'sort' => $this->resolvedSort(),
            'sort_by' => $this->validated('sort_by', null),
            'sort_direction' => $this->validated('sort_direction', $this->validated('sort_order', null)),
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolvedFilters(): array
    {
        $filters = [];

        foreach (self::FILTERABLE_FIELDS as $field) {
            $value = $this->validated($field, null);

            if ($value === null || $value === '') {
                continue;
            }

            $filters[$field] = $value;
        }

        foreach (VwKurikulumSummarySemesterSearchCatalog::searchableKeys() as $field) {
            $value = $this->validated($this->resolveSearchInputKey($field), null);

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $filters[$field] = ['search' => $value];
        }

        foreach (self::FILTERABLE_FIELDS as $field) {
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

    /**
     * @return array<string, string>
     */
    private function resolvedSort(): array
    {
        $sortBy = $this->validated('sort_by', null);

        if (! is_string($sortBy) || trim($sortBy) === '') {
            return [];
        }

        return [
            trim($sortBy) => strtolower((string) $this->validated('sort_direction', $this->validated('sort_order', 'asc'))) === 'desc'
                ? 'desc'
                : 'asc',
        ];
    }

    private function resolveSearchInputKey(string $field): string
    {
        return str_starts_with($field, 'search_') ? $field : 'search_'.$field;
    }
}