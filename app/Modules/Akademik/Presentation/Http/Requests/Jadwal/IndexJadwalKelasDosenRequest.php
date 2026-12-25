<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasDosenData;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasDosenSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexJadwalKelasDosenRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_jadwal_kelas_matkul',
        'id_dosen',
        'is_primary',
        'is_upload',
        'id_aktivitas_mengajar',
    ];

    private const RANGE_FIELD_RULES = [
        'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
        'id_dosen' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_primary',
            'search_is_primary',
            'is_upload',
            'search_is_upload',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'id_dosen' => ['sometimes', 'nullable', 'integer'],
            'is_primary' => ['sometimes', 'nullable', 'boolean'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'id_aktivitas_mengajar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_is_primary' => ['sometimes', 'nullable', 'boolean'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_id_aktivitas_mengajar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_from_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexJadwalKelasDosenData
    {
        return new IndexJadwalKelasDosenData(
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

        foreach (JadwalKelasDosenSearchCatalog::searchableKeys() as $field) {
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