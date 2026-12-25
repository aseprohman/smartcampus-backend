<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Domain\Support\Kurikulum\VwKurikulumObeSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwKurikulumObeSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SummaryObeRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id',
        'kurikulum',
        'id_prodi',
        'prodi',
        'profil_lulusan',
        'cpl',
        'cpmk',
        'subcpmk',
        'mk',
        'total_sks',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'nullable', 'integer'],
            'kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'cpl' => ['sometimes', 'nullable', 'integer'],
            'cpmk' => ['sometimes', 'nullable', 'integer'],
            'subcpmk' => ['sometimes', 'nullable', 'integer'],
            'mk' => ['sometimes', 'nullable', 'integer'],
            'total_sks' => ['sometimes', 'nullable', 'integer'],

            'search_id' => ['sometimes', 'nullable', 'integer'],
            'search_kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_subcpmk' => ['sometimes', 'nullable', 'integer'],
            'search_mk' => ['sometimes', 'nullable', 'integer'],
            'search_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_id' => ['sometimes', 'nullable', 'integer'],
            'search_to_id' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_to_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_from_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_to_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_from_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_to_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_from_subcpmk' => ['sometimes', 'nullable', 'integer'],
            'search_to_subcpmk' => ['sometimes', 'nullable', 'integer'],
            'search_from_mk' => ['sometimes', 'nullable', 'integer'],
            'search_to_mk' => ['sometimes', 'nullable', 'integer'],
            'search_from_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks' => ['sometimes', 'nullable', 'integer'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwKurikulumObeSortCatalog::sortableKeys())],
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

        foreach (VwKurikulumObeSearchCatalog::searchableKeys() as $field) {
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
