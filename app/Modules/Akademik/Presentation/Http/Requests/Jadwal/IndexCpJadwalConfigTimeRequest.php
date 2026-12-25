<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexCpJadwalConfigTimeData;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigTimeSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexCpJadwalConfigTimeRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_prodi',
        'id_prodi_kelas',
        'id_hari',
        'start_time',
        'end_time',
        'is_unlisted',
        'id_ruangan',
    ];

    private const RANGE_FIELD_RULES = [
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
        'id_hari' => ['sometimes', 'nullable', 'integer'],
        'id_ruangan' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_unlisted',
            'search_is_unlisted',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'id_hari' => ['sometimes', 'nullable', 'integer'],
            'start_time' => ['sometimes', 'nullable'],
            'end_time' => ['sometimes', 'nullable'],
            'is_unlisted' => ['sometimes', 'nullable', 'boolean'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_start_time' => ['sometimes', 'nullable'],
            'search_end_time' => ['sometimes', 'nullable'],
            'search_is_unlisted' => ['sometimes', 'nullable', 'boolean'],
            'search_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_hari' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexCpJadwalConfigTimeData
    {
        return new IndexCpJadwalConfigTimeData(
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

        foreach (CpJadwalConfigTimeSearchCatalog::searchableKeys() as $field) {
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