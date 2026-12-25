<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Domain\Support\Penilaian\VwSummaryKelasPenilaianSearchCatalog;
use App\Modules\Akademik\Domain\Support\Penilaian\VwSummaryKelasPenilaianSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class SummaryKelasRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_jadwal_kelas_matkul',
        'id_program_kuliah',
        'id_prodi',
        'kode_prodi',
        'prodi',
        'id_prodi_kelas',
        'prodi_kelas',
        'id_tahun_akademik',
        'tahun_akademik',
        'semester',
        'id_matkul',
        'kode_matkul',
        'nama_matkul',
        'kelas',
        'sks',
        'id_hari',
        'hari',
        'jam_start',
        'jam_end',
        'id_ruangan',
        'kode_ruangan',
        'nama_ruangan',
        'jumlah_mahasiswa',
        'jumlah_sudah_dinilai',
        'jumlah_belum_dinilai',
        'persentase_sudah_dinilai',
        'semua_sudah_dinilai',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'semua_sudah_dinilai',
            'search_semua_sudah_dinilai',

        ]);
    }

    public function rules(): array
    {
        return [
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'kode_prodi' => ['sometimes', 'nullable', 'string', 'max:30'],
            'prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'prodi_kelas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'tahun_akademik' => ['sometimes', 'nullable', 'string'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'kode_matkul' => ['sometimes', 'nullable', 'string', 'max:20'],
            'nama_matkul' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_hari' => ['sometimes', 'nullable', 'integer'],
            'hari' => ['sometimes', 'nullable', 'string', 'max:50'],
            'jam_start' => ['sometimes', 'nullable', 'string'],
            'jam_end' => ['sometimes', 'nullable', 'string'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'kode_ruangan' => ['sometimes', 'nullable', 'string', 'max:20'],
            'nama_ruangan' => ['sometimes', 'nullable', 'string', 'max:30'],
            'jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'jumlah_sudah_dinilai' => ['sometimes', 'nullable', 'integer'],
            'jumlah_belum_dinilai' => ['sometimes', 'nullable', 'integer'],
            'persentase_sudah_dinilai' => ['sometimes', 'nullable', 'numeric'],
            'semua_sudah_dinilai' => ['sometimes', 'nullable', 'boolean'],

            'search_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_kode_prodi' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_prodi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_prodi_kelas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_tahun_akademik' => ['sometimes', 'nullable', 'string'],
            'search_semester' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_kode_matkul' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_nama_matkul' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_sks' => ['sometimes', 'nullable', 'integer'],
            'search_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_hari' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_jam_start' => ['sometimes', 'nullable', 'string'],
            'search_jam_end' => ['sometimes', 'nullable', 'string'],
            'search_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_kode_ruangan' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_nama_ruangan' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_sudah_dinilai' => ['sometimes', 'nullable', 'integer'],
            'search_jumlah_belum_dinilai' => ['sometimes', 'nullable', 'integer'],
            'search_persentase_sudah_dinilai' => ['sometimes', 'nullable', 'numeric'],
            'search_semua_sudah_dinilai' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_program_kuliah' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_semester' => ['sometimes', 'nullable', 'integer'],
            'search_to_semester' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_sudah_dinilai' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_sudah_dinilai' => ['sometimes', 'nullable', 'integer'],
            'search_from_jumlah_belum_dinilai' => ['sometimes', 'nullable', 'integer'],
            'search_to_jumlah_belum_dinilai' => ['sometimes', 'nullable', 'integer'],
            'search_from_persentase_sudah_dinilai' => ['sometimes', 'nullable', 'numeric'],
            'search_to_persentase_sudah_dinilai' => ['sometimes', 'nullable', 'numeric'],

            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(VwSummaryKelasPenilaianSortCatalog::sortableKeys())],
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

        foreach (VwSummaryKelasPenilaianSearchCatalog::searchableKeys() as $field) {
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