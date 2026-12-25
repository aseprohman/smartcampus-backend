<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Domain\Support\KRS\VwKontrakStudiSearchCatalog;
use App\Modules\Akademik\Domain\Support\KRS\VwKontrakStudiSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class StatusRegistrasiRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa',
        'id_prodi',
        'prodi',
        'id_prodi_kelas',
        'prodi_kelas',
        'id_periode_masuk',
        'angkatan',
        'nama',
        'nim',
        'id_krs_mahasiswa',
        'id_tahun_akademik',
        'status',
        'boleh_krs',
        'id_status_mahasiswa',
        'status_mahasiswa',
        'is_approve',
        'is_mbkm',
        'tgl_approve',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'boleh_krs',
            'search_boleh_krs',
            'is_approve',
            'search_is_approve',
            'is_mbkm',
            'search_is_mbkm',

        ]);
    }

    public function rules(): array
    {
        return [
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'prodi_kelas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'angkatan' => ['sometimes', 'nullable', 'string'],
            'nama' => ['sometimes', 'nullable', 'string', 'max:100'],
            'nim' => ['sometimes', 'nullable', 'string', 'max:30'],
            'id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'status' => ['sometimes', 'nullable', 'string'],
            'boleh_krs' => ['sometimes', 'nullable', 'boolean'],
            'id_status_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'status_mahasiswa' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_approve' => ['sometimes', 'nullable', 'boolean'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'tgl_approve' => ['sometimes', 'nullable', 'date'],

            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_prodi_kelas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_angkatan' => ['sometimes', 'nullable', 'string'],
            'search_nama' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_nim' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_status' => ['sometimes', 'nullable', 'string'],
            'search_boleh_krs' => ['sometimes', 'nullable', 'boolean'],
            'search_id_status_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_status_mahasiswa' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_is_approve' => ['sometimes', 'nullable', 'boolean'],
            'search_is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'search_tgl_approve' => ['sometimes', 'nullable', 'date'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_status_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_status_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_approve' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_approve' => ['sometimes', 'nullable', 'date'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwKontrakStudiSortCatalog::sortableKeys())],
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

        foreach (VwKontrakStudiSearchCatalog::searchableKeys() as $field) {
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