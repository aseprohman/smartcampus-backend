<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Penilaian\IndexStudiTranskripNilaiData;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripNilaiSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexStudiTranskripNilaiRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_matkul',
        'bobot',
        'grade',
        'is_lulus',
        'semester',
        'id_studi_transkrip',
        'nilai',
        'sks',
        'id_konversi_aktivitas',
        'id_nilai_transfer',
        'id_jadwal_kelas_matkul',
        'id_mahasiswa',
    ];

    private const RANGE_FIELD_RULES = [
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'bobot' => ['sometimes', 'nullable', 'numeric'],
        'semester' => ['sometimes', 'nullable', 'integer'],
        'id_studi_transkrip' => ['sometimes', 'nullable', 'integer'],
        'nilai' => ['sometimes', 'nullable', 'integer'],
        'sks' => ['sometimes', 'nullable', 'integer'],
        'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
        'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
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
        ]);
    }

    public function rules(): array
    {
        return [
            'student_key' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'bobot' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:3'],
            'is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'id_studi_transkrip' => ['sometimes', 'nullable', 'integer'],
            'nilai' => ['sometimes', 'nullable', 'integer'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_nilai_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_grade' => ['sometimes', 'nullable', 'string', 'max:3'],
            'search_is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'search_semester' => ['sometimes', 'nullable', 'integer'],
            'search_id_studi_transkrip' => ['sometimes', 'nullable', 'integer'],
            'search_nilai' => ['sometimes', 'nullable', 'integer'],
            'search_sks' => ['sometimes', 'nullable', 'integer'],
            'search_id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_nilai_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_to_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_from_semester' => ['sometimes', 'nullable', 'integer'],
            'search_to_semester' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_studi_transkrip' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_studi_transkrip' => ['sometimes', 'nullable', 'integer'],
            'search_from_nilai' => ['sometimes', 'nullable', 'integer'],
            'search_to_nilai' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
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

    public function toData(): IndexStudiTranskripNilaiData
    {
        return new IndexStudiTranskripNilaiData(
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

        foreach (StudiTranskripNilaiSearchCatalog::searchableKeys() as $field) {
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
