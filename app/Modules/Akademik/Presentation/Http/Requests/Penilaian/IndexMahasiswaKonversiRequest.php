<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Penilaian\IndexMahasiswaKonversiData;
use App\Modules\Akademik\Domain\Support\Penilaian\MahasiswaKonversiSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMahasiswaKonversiRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa',
        'is_valid',
        'id_pt_asal',
        'id_prodi_all',
        'datas',
        'notes',
        'id_mahasiswa_aktivitas',
        'id_tahun_akademik',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
        'id_pt_asal' => ['sometimes', 'nullable', 'integer'],
        'id_prodi_all' => ['sometimes', 'nullable', 'integer'],
        'id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_valid',
            'search_is_valid',
        ]);
    }

    public function rules(): array
    {
        return [
            'student_key' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'is_valid' => ['sometimes', 'nullable', 'boolean'],
            'id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'id_prodi_all' => ['sometimes', 'nullable', 'integer'],
            'datas' => ['sometimes', 'nullable', 'array'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:400'],
            'id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_is_valid' => ['sometimes', 'nullable', 'boolean'],
            'search_id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi_all' => ['sometimes', 'nullable', 'integer'],
            'search_datas' => ['sometimes', 'nullable', 'array'],
            'search_notes' => ['sometimes', 'nullable', 'string', 'max:400'],
            'search_id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_nim' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_nama' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_all' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_all' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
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

    public function toData(): IndexMahasiswaKonversiData
    {
        return new IndexMahasiswaKonversiData(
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

        foreach (MahasiswaKonversiSearchCatalog::searchableKeys() as $field) {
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
