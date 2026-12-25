<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\IndexMahasiswaNilaiMatkulData;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaNilaiMatkulSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexMahasiswaNilaiMatkulRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa',
        'id_tahun_akademik',
        'id_matkul',
        'nilai',
        'bobot',
        'grade',
        'is_lulus',
        'is_publish',
        'is_final',
        'semester',
        'id_krs_mahasiswa_matkul',
        'is_upload',
        'is_konversi',
        'id_mahasiswa_konversi_nilai',
        'is_transfer',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'nilai' => ['sometimes', 'nullable', 'numeric'],
        'bobot' => ['sometimes', 'nullable', 'numeric'],
        'semester' => ['sometimes', 'nullable', 'integer'],
        'id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer'],
        'id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_lulus',
            'search_is_lulus',
            'is_publish',
            'search_is_publish',
            'is_final',
            'search_is_final',
            'is_upload',
            'search_is_upload',
            'is_konversi',
            'search_is_konversi',
            'is_transfer',
            'search_is_transfer',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'nilai' => ['sometimes', 'nullable', 'numeric'],
            'bobot' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:3'],
            'is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'is_publish' => ['sometimes', 'nullable', 'boolean'],
            'is_final' => ['sometimes', 'nullable', 'boolean'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'is_konversi' => ['sometimes', 'nullable', 'boolean'],
            'id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer'],
            'is_transfer' => ['sometimes', 'nullable', 'boolean'],
            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_nilai' => ['sometimes', 'nullable', 'numeric'],
            'search_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_grade' => ['sometimes', 'nullable', 'string', 'max:3'],
            'search_is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'search_is_publish' => ['sometimes', 'nullable', 'boolean'],
            'search_is_final' => ['sometimes', 'nullable', 'boolean'],
            'search_semester' => ['sometimes', 'nullable', 'integer'],
            'search_id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_is_konversi' => ['sometimes', 'nullable', 'boolean'],
            'search_id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer'],
            'search_is_transfer' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_nilai' => ['sometimes', 'nullable', 'numeric'],
            'search_to_nilai' => ['sometimes', 'nullable', 'numeric'],
            'search_from_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_to_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_from_semester' => ['sometimes', 'nullable', 'integer'],
            'search_to_semester' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_krs_mahasiswa_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa_konversi_nilai' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMahasiswaNilaiMatkulData
    {
        return new IndexMahasiswaNilaiMatkulData(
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

        foreach (MahasiswaNilaiMatkulSearchCatalog::searchableKeys() as $field) {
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