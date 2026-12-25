<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Domain\Support\Kurikulum\VwSummaryProfilLulusanSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwSummaryProfilLulusanSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class SummaryProfilLulusanRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_obe_profil_lulusan',
        'id_kurikulum',
        'kode_profil_lulusan',
        'profil_lulusan',
        'deskripsi',
        'is_active',
        'jumlah_cpl',
        'jumlah_mata_kuliah',
        'jumlah_sks',
        'jumlah_cpmk',
        'jumlah_sub_cpmk',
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
            'id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'kode_profil_lulusan' => ['sometimes', 'nullable', 'string', 'max:30'],
            'profil_lulusan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'jumlah_cpl' => ['sometimes', 'nullable', 'integer'],
            'jumlah_mata_kuliah' => ['sometimes', 'nullable', 'integer'],
            'jumlah_sks' => ['sometimes', 'nullable', 'integer'],
            'jumlah_cpmk' => ['sometimes', 'nullable', 'integer'],
            'jumlah_sub_cpmk' => ['sometimes', 'nullable', 'integer'],

            'search_id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_kode_profil_lulusan' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_profil_lulusan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_deskripsi' => ['sometimes', 'nullable', 'string'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_jumlah_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_mata_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_sks' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_mata_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_mata_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_sub_cpmk' => ['sometimes', 'nullable', 'integer'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwSummaryProfilLulusanSortCatalog::sortableKeys())],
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

        foreach (VwSummaryProfilLulusanSearchCatalog::searchableKeys() as $field) {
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