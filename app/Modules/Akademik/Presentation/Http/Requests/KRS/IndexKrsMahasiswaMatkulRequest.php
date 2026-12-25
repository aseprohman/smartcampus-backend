<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Application\DTO\KRS\IndexKrsMahasiswaMatkulData;
use App\Modules\Akademik\Domain\Support\KRS\KrsMahasiswaMatkulSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexKrsMahasiswaMatkulRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_krs_mahasiswa',
        'id_matkul',
        'sks',
        'id_jadwal_kelas_matkul',
        'is_upload',
        'is_approve',
        'notes',
        'is_mbkm',
        'status',
    ];

    private const RANGE_FIELD_RULES = [
        'id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'sks' => ['sometimes', 'nullable', 'integer'],
        'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_upload',
            'search_is_upload',
            'is_approve',
            'search_is_approve',
            'is_mbkm',
            'search_is_mbkm',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'is_approve' => ['sometimes', 'nullable', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_sks' => ['sometimes', 'nullable', 'integer'],
            'search_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_is_approve' => ['sometimes', 'nullable', 'boolean'],
            'search_notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'search_status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_from_id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_krs_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexKrsMahasiswaMatkulData
    {
        return new IndexKrsMahasiswaMatkulData(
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

        foreach (KrsMahasiswaMatkulSearchCatalog::searchableKeys() as $field) {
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