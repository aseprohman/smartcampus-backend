<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Penilaian\IndexMahasiswaKonversiNilaiData;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiNilaiSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMahasiswaKonversiNilaiRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa_konversi',
        'kode_mk_asal',
        'mk_asal',
        'sks_asal',
        'nilai_asal',
        'id_matkul',
        'nilai',
        'grade',
        'sks',
        'nilai_huruf_asal',
        'id_feeder',
        'id_transfer',
        'id_konversi_aktivitas',
        'id_anggota',
        'is_kampus_merdeka',
        'id_tahun_akademik',
        'is_upload',
        'nilai_angka',
        'is_copy',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa_konversi' => ['sometimes', 'nullable', 'integer'],
        'sks_asal' => ['sometimes', 'nullable', 'integer'],
        'nilai_asal' => ['sometimes', 'nullable', 'numeric'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'nilai' => ['sometimes', 'nullable', 'numeric'],
        'sks' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'nilai_angka' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_kampus_merdeka',
            'search_is_kampus_merdeka',
            'is_upload',
            'search_is_upload',
            'is_copy',
            'search_is_copy',
        ]);
    }

    public function rules(): array
    {
        return [
            'student_key' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'id_mahasiswa_konversi' => ['sometimes', 'nullable', 'integer'],
            'kode_mk_asal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'mk_asal' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sks_asal' => ['sometimes', 'nullable', 'integer'],
            'nilai_asal' => ['sometimes', 'nullable', 'numeric'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'nilai' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'nilai_huruf_asal' => ['sometimes', 'nullable', 'string', 'max:3'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'nilai_angka' => ['sometimes', 'nullable', 'integer'],
            'is_copy' => ['sometimes', 'nullable', 'boolean'],
            'search_id_mahasiswa_konversi' => ['sometimes', 'nullable', 'integer'],
            'search_kode_mk_asal' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_mk_asal' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_sks_asal' => ['sometimes', 'nullable', 'integer'],
            'search_nilai_asal' => ['sometimes', 'nullable', 'numeric'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_nilai' => ['sometimes', 'nullable', 'numeric'],
            'search_grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'search_sks' => ['sometimes', 'nullable', 'integer'],
            'search_nilai_huruf_asal' => ['sometimes', 'nullable', 'string', 'max:3'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_nilai_angka' => ['sometimes', 'nullable', 'integer'],
            'search_is_copy' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_mahasiswa_konversi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa_konversi' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks_asal' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks_asal' => ['sometimes', 'nullable', 'integer'],
            'search_from_nilai_asal' => ['sometimes', 'nullable', 'numeric'],
            'search_to_nilai_asal' => ['sometimes', 'nullable', 'numeric'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_nilai' => ['sometimes', 'nullable', 'numeric'],
            'search_to_nilai' => ['sometimes', 'nullable', 'numeric'],
            'search_from_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_nilai_angka' => ['sometimes', 'nullable', 'integer'],
            'search_to_nilai_angka' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function studentKey(): ?string
    {
        $value = trim((string) $this->validated('student_key'));

        return $value === '' ? null : $value;
    }

    public function toData(): IndexMahasiswaKonversiNilaiData
    {
        return new IndexMahasiswaKonversiNilaiData(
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

        foreach (MahasiswaKonversiNilaiSearchCatalog::searchableKeys() as $field) {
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
