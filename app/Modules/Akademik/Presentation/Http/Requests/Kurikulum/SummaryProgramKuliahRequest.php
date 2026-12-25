<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Domain\Support\Kurikulum\VwProgramKuliahResumeSearchCatalog;
use App\Modules\Akademik\Domain\Support\Kurikulum\VwProgramKuliahResumeSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class SummaryProgramKuliahRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id',
        'nama_prodi',
        'angkatan',
        'kelas_program',
        'kurikulum',
        'is_active',
        'jumlah_mahasiswa',
        'jumlah_rombel',
        'matkul_no_pengampu',
        'created_at',
        'updated_at',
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
            'id' => ['sometimes', 'nullable', 'integer'],
            'nama_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'angkatan' => ['sometimes', 'nullable', 'integer'],
            'kelas_program' => ['sometimes', 'nullable', 'string', 'max:50'],
            'kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'jumlah_rombel' => ['sometimes', 'nullable', 'integer'],
            'matkul_no_pengampu' => ['sometimes', 'nullable', 'integer'],
            'created_at' => ['sometimes', 'nullable', 'date'],
            'updated_at' => ['sometimes', 'nullable', 'date'],

            'search_id' => ['sometimes', 'nullable', 'integer'],
            'search_nama_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_angkatan' => ['sometimes', 'nullable', 'integer'],
            'search_kelas_program' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_kurikulum' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_rombel' => ['sometimes', 'nullable', 'integer'],
            'search_matkul_no_pengampu' => ['sometimes', 'nullable', 'integer'],
            'search_created_at' => ['sometimes', 'nullable', 'date'],
            'search_updated_at' => ['sometimes', 'nullable', 'date'],
            'search_from_id' => ['sometimes', 'nullable', 'integer'],
            'search_to_id' => ['sometimes', 'nullable', 'integer'],
            'search_from_angkatan' => ['sometimes', 'nullable', 'integer'],
            'search_to_angkatan' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_rombel' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_rombel' => ['sometimes', 'nullable', 'integer'],
            'search_from_matkul_no_pengampu' => ['sometimes', 'nullable', 'integer'],
            'search_to_matkul_no_pengampu' => ['sometimes', 'nullable', 'integer'],
            'search_from_created_at' => ['sometimes', 'nullable', 'date'],
            'search_to_created_at' => ['sometimes', 'nullable', 'date'],
            'search_from_updated_at' => ['sometimes', 'nullable', 'date'],
            'search_to_updated_at' => ['sometimes', 'nullable', 'date'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwProgramKuliahResumeSortCatalog::sortableKeys())],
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

        foreach (VwProgramKuliahResumeSearchCatalog::searchableKeys() as $field) {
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