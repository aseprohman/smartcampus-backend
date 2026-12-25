<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\IndexProgramKuliahData;
use App\Modules\Akademik\Domain\Support\Master\ProgramKuliahSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexProgramKuliahRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_prodi',
        'id_tahun_akademik',
        'is_active',
        'quotas',
        'info',
        'id_prodi_kelas',
        'id_kurikulum',
        'target_mahasiswa',
        'jml_ikut_seleksi',
        'jml_lulus_seleksi',
        'jml_daftar_ulang',
        'jml_mundur',
        'jml_mgu_pertemuan',
        'tgl_awal',
        'tgl_akhir',
    ];

    private const RANGE_FIELD_RULES = [
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'quotas' => ['sometimes', 'nullable', 'integer'],
        'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
        'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
        'target_mahasiswa' => ['sometimes', 'nullable', 'integer'],
        'jml_ikut_seleksi' => ['sometimes', 'nullable', 'integer'],
        'jml_lulus_seleksi' => ['sometimes', 'nullable', 'integer'],
        'jml_daftar_ulang' => ['sometimes', 'nullable', 'integer'],
        'jml_mundur' => ['sometimes', 'nullable', 'integer'],
        'jml_mgu_pertemuan' => ['sometimes', 'nullable', 'integer'],
        'tgl_awal' => ['sometimes', 'nullable', 'date'],
        'tgl_akhir' => ['sometimes', 'nullable', 'date'],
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
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'quotas' => ['sometimes', 'nullable', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'target_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'jml_ikut_seleksi' => ['sometimes', 'nullable', 'integer'],
            'jml_lulus_seleksi' => ['sometimes', 'nullable', 'integer'],
            'jml_daftar_ulang' => ['sometimes', 'nullable', 'integer'],
            'jml_mundur' => ['sometimes', 'nullable', 'integer'],
            'jml_mgu_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'tgl_awal' => ['sometimes', 'nullable', 'date'],
            'tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_quotas' => ['sometimes', 'nullable', 'integer'],
            'search_info' => ['sometimes', 'nullable', 'array'],
            'search_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_target_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_jml_ikut_seleksi' => ['sometimes', 'nullable', 'integer'],
            'search_jml_lulus_seleksi' => ['sometimes', 'nullable', 'integer'],
            'search_jml_daftar_ulang' => ['sometimes', 'nullable', 'integer'],
            'search_jml_mundur' => ['sometimes', 'nullable', 'integer'],
            'search_jml_mgu_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_tgl_awal' => ['sometimes', 'nullable', 'date'],
            'search_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_quotas' => ['sometimes', 'nullable', 'integer'],
            'search_to_quotas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_from_target_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_target_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_jml_ikut_seleksi' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_ikut_seleksi' => ['sometimes', 'nullable', 'integer'],
            'search_from_jml_lulus_seleksi' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_lulus_seleksi' => ['sometimes', 'nullable', 'integer'],
            'search_from_jml_daftar_ulang' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_daftar_ulang' => ['sometimes', 'nullable', 'integer'],
            'search_from_jml_mundur' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_mundur' => ['sometimes', 'nullable', 'integer'],
            'search_from_jml_mgu_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_mgu_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_awal' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_awal' => ['sometimes', 'nullable', 'date'],
            'search_from_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexProgramKuliahData
    {
        return new IndexProgramKuliahData(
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

        foreach (ProgramKuliahSearchCatalog::searchableKeys() as $field) {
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