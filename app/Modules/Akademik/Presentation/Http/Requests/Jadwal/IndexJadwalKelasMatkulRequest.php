<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasMatkulData;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexJadwalKelasMatkulRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_program_kuliah',
        'id_prodi',
        'id_prodi_kelas',
        'id_tahun_akademik',
        'id_matkul',
        'kelas',
        'id_hari',
        'id_ruangan',
        'sks',
        'jam_start',
        'jam_end',
        'tgl_mulai',
        'jml_pertemuan',
        'jml_pengajar',
        'codegen',
        'is_final',
        'is_dateplan',
        'css_class',
        'id_dosen',
        'id_feeder',
        'is_validasi',
        'is_online',
        'tgl_akhir',
        'tgl_tutup',
        'kapasitas',
    ];

    private const RANGE_FIELD_RULES = [
        'id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'id_hari' => ['sometimes', 'nullable', 'integer'],
        'id_ruangan' => ['sometimes', 'nullable', 'integer'],
        'sks' => ['sometimes', 'nullable', 'integer'],
        'tgl_mulai' => ['sometimes', 'nullable', 'date'],
        'jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
        'jml_pengajar' => ['sometimes', 'nullable', 'integer'],
        'tgl_akhir' => ['sometimes', 'nullable', 'date'],
        'tgl_tutup' => ['sometimes', 'nullable', 'date'],
        'kapasitas' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_final',
            'search_is_final',
            'is_dateplan',
            'search_is_dateplan',
            'is_validasi',
            'search_is_validasi',
            'is_online',
            'search_is_online',
        ]);
    }

    public function rules(): array
    {
        return array_merge([
            'id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'id_hari' => ['sometimes', 'nullable', 'integer'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'jam_start' => ['sometimes', 'nullable'],
            'jam_end' => ['sometimes', 'nullable'],
            'tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'jml_pengajar' => ['sometimes', 'nullable', 'integer'],
            'codegen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_final' => ['sometimes', 'nullable', 'boolean'],
            'is_dateplan' => ['sometimes', 'nullable', 'boolean'],
            'css_class' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_dosen' => ['sometimes', 'nullable', 'string'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_validasi' => ['sometimes', 'nullable', 'boolean'],
            'is_online' => ['sometimes', 'nullable', 'boolean'],
            'tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'tgl_tutup' => ['sometimes', 'nullable', 'date'],
            'kapasitas' => ['sometimes', 'nullable', 'integer'],
            'search_id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_sks' => ['sometimes', 'nullable', 'integer'],
            'search_jam_start' => ['sometimes', 'nullable'],
            'search_jam_end' => ['sometimes', 'nullable'],
            'search_tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'search_jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_jml_pengajar' => ['sometimes', 'nullable', 'integer'],
            'search_codegen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_final' => ['sometimes', 'nullable', 'boolean'],
            'search_is_dateplan' => ['sometimes', 'nullable', 'boolean'],
            'search_css_class' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_dosen' => ['sometimes', 'nullable', 'string'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_validasi' => ['sometimes', 'nullable', 'boolean'],
            'search_is_online' => ['sometimes', 'nullable', 'boolean'],
            'search_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_tgl_tutup' => ['sometimes', 'nullable', 'date'],
            'search_kapasitas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'search_from_jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_from_jml_pengajar' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_pengajar' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_from_tgl_tutup' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_tutup' => ['sometimes', 'nullable', 'date'],
            'search_from_kapasitas' => ['sometimes', 'nullable', 'integer'],
            'search_to_kapasitas' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ], $this->catalogSearchRules());
    }

    public function toData(): IndexJadwalKelasMatkulData
    {
        return new IndexJadwalKelasMatkulData(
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

        foreach (JadwalKelasMatkulSearchCatalog::searchableKeys() as $field) {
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

    /**
     * @return array<string, array<int, string>>
     */
    private function catalogSearchRules(): array
    {
        $rules = [];

        foreach (JadwalKelasMatkulSearchCatalog::searchableMap() as $alias => $definition) {
            if (in_array($alias, self::FILTERABLE_FIELDS, true)) {
                continue;
            }

            $rules['search_'.$alias] = ($definition['mode'] ?? 'text') === 'exact'
                ? ['sometimes', 'nullable', 'integer']
                : ['sometimes', 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
