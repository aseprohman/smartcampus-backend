<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexMMatkulData;
use App\Modules\Akademik\Domain\Support\Kurikulum\MMatkulSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexMMatkulRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'kode',
        'nama_matkul_ind',
        'singkatan_matkul_ind',
        'nama_matkul_eng',
        'singkatan_matkul_eng',
        'sks_teori',
        'sks_praktikum',
        'sks_praktikum_lapangan',
        'is_active',
        'min_bobot',
        'id_matkul_sifat',
        'id_matkul_kelompok',
        'id_kurikulum_jenis',
        'info',
        'sks_simulasi',
        'min_ipk',
        'jml_pertemuan',
        'semester',
        'ada_sap',
        'ada_silabus',
        'ada_bahan_ajar',
        'ada_acara_praktek',
        'ada_diktat',
        'id_feeder',
        'is_change',
        'id_prodi',
        'is_wajib',
        'is_matkul_praktikum',
    ];

    private const RANGE_FIELD_RULES = [
        'sks_teori' => ['sometimes', 'nullable', 'integer'],
        'sks_praktikum' => ['sometimes', 'nullable', 'integer'],
        'sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
        'min_bobot' => ['sometimes', 'nullable', 'numeric'],
        'id_matkul_sifat' => ['sometimes', 'nullable', 'integer'],
        'id_matkul_kelompok' => ['sometimes', 'nullable', 'integer'],
        'id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer'],
        'sks_simulasi' => ['sometimes', 'nullable', 'integer'],
        'min_ipk' => ['sometimes', 'nullable', 'numeric'],
        'jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
        'semester' => ['sometimes', 'nullable', 'integer'],
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'is_wajib' => ['sometimes', 'nullable', 'integer'],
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
            'ada_sap',
            'search_ada_sap',
            'ada_silabus',
            'search_ada_silabus',
            'ada_bahan_ajar',
            'search_ada_bahan_ajar',
            'ada_acara_praktek',
            'search_ada_acara_praktek',
            'ada_diktat',
            'search_ada_diktat',
            'is_change',
            'search_is_change',
            'is_matkul_praktikum',
            'search_is_matkul_praktikum',
        ]);
    }

    public function rules(): array
    {
        return [
            'kode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'nama_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:100'],
            'singkatan_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:10'],
            'nama_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:100'],
            'singkatan_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:10'],
            'sks_teori' => ['sometimes', 'nullable', 'integer'],
            'sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'min_bobot' => ['sometimes', 'nullable', 'numeric'],
            'id_matkul_sifat' => ['sometimes', 'nullable', 'integer'],
            'id_matkul_kelompok' => ['sometimes', 'nullable', 'integer'],
            'id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'min_ipk' => ['sometimes', 'nullable', 'numeric'],
            'jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'ada_sap' => ['sometimes', 'nullable', 'boolean'],
            'ada_silabus' => ['sometimes', 'nullable', 'boolean'],
            'ada_bahan_ajar' => ['sometimes', 'nullable', 'boolean'],
            'ada_acara_praktek' => ['sometimes', 'nullable', 'boolean'],
            'ada_diktat' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_change' => ['sometimes', 'nullable', 'boolean'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'is_wajib' => ['sometimes', 'nullable', 'integer'],
            'is_matkul_praktikum' => ['sometimes', 'nullable', 'boolean'],
            'search_kode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_nama_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_singkatan_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:10'],
            'search_nama_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_singkatan_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:10'],
            'search_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'search_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'search_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_min_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_id_matkul_sifat' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul_kelompok' => ['sometimes', 'nullable', 'integer'],
            'search_id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer'],
            'search_info' => ['sometimes', 'nullable', 'array'],
            'search_sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'search_min_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_semester' => ['sometimes', 'nullable', 'integer'],
            'search_ada_sap' => ['sometimes', 'nullable', 'boolean'],
            'search_ada_silabus' => ['sometimes', 'nullable', 'boolean'],
            'search_ada_bahan_ajar' => ['sometimes', 'nullable', 'boolean'],
            'search_ada_acara_praktek' => ['sometimes', 'nullable', 'boolean'],
            'search_ada_diktat' => ['sometimes', 'nullable', 'boolean'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_change' => ['sometimes', 'nullable', 'boolean'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_is_wajib' => ['sometimes', 'nullable', 'integer'],
            'search_is_matkul_praktikum' => ['sometimes', 'nullable', 'boolean'],
            'search_from_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_teori' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_min_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_to_min_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_from_id_matkul_sifat' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul_sifat' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul_kelompok' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul_kelompok' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'search_from_min_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_to_min_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_from_jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_from_semester' => ['sometimes', 'nullable', 'integer'],
            'search_to_semester' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_is_wajib' => ['sometimes', 'nullable', 'integer'],
            'search_to_is_wajib' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMMatkulData
    {
        return new IndexMMatkulData(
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

        foreach (MMatkulSearchCatalog::searchableKeys() as $field) {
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