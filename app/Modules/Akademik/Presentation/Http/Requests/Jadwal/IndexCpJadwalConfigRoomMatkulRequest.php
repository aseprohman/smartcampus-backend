<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexCpJadwalConfigRoomMatkulData;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigRoomMatkulSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexCpJadwalConfigRoomMatkulRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'start_time',
        'end_time',
        'id_ruangan',
        'id_matkul',
    ];

    private const RANGE_FIELD_RULES = [
        'id_ruangan' => ['sometimes', 'nullable', 'integer'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'start_time' => ['sometimes', 'nullable'],
            'end_time' => ['sometimes', 'nullable'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_start_time' => ['sometimes', 'nullable'],
            'search_end_time' => ['sometimes', 'nullable'],
            'search_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexCpJadwalConfigRoomMatkulData
    {
        return new IndexCpJadwalConfigRoomMatkulData(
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

        foreach (CpJadwalConfigRoomMatkulSearchCatalog::searchableKeys() as $field) {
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