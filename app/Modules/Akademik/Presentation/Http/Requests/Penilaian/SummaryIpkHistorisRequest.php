<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Domain\Support\Penilaian\VwIpkHistorisMahasiswaSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\VwIpkHistorisMahasiswaSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


final class SummaryIpkHistorisRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_tahun_akademik',
        'tahun_akademik',
        'id_prodi',
        'kode_prodi',
        'prodi',
        'id_periode_masuk',
        'tahun_angkatan',
        'angkatan',
        'id_mahasiswa',
        'nim',
        'nama',
        'jumlah_matkul_ipk',
        'jumlah_sks_ipk',
        'ipk',
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'tahun_akademik' => ['sometimes', 'nullable', 'string'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'kode_prodi' => ['sometimes', 'nullable', 'string', 'max:30'],
            'prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'tahun_angkatan' => ['sometimes', 'nullable', 'integer'],
            'angkatan' => ['sometimes', 'nullable', 'string'],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'nim' => ['sometimes', 'nullable', 'string', 'max:30'],
            'nama' => ['sometimes', 'nullable', 'string'],
            'jumlah_matkul_ipk' => ['sometimes', 'nullable', 'integer'],
            'jumlah_sks_ipk' => ['sometimes', 'nullable', 'integer'],
            'ipk' => ['sometimes', 'nullable', 'numeric'],

            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_tahun_akademik' => ['sometimes', 'nullable', 'string'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_kode_prodi' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_tahun_angkatan' => ['sometimes', 'nullable', 'integer'],
            'search_angkatan' => ['sometimes', 'nullable', 'string'],
            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_nim' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_nama' => ['sometimes', 'nullable', 'string'],
            'search_jumlah_matkul_ipk' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_sks_ipk' => ['sometimes', 'nullable', 'integer'],
            'search_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_from_tahun_angkatan' => ['sometimes', 'nullable', 'integer'],
            'search_to_tahun_angkatan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_matkul_ipk' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_matkul_ipk' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_sks_ipk' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_sks_ipk' => ['sometimes', 'nullable', 'integer'],
            'search_from_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_to_ipk' => ['sometimes', 'nullable', 'numeric'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwIpkHistorisMahasiswaSortCatalog::sortableKeys())],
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

        foreach (VwIpkHistorisMahasiswaSearchCatalog::searchableKeys() as $field) {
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