<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\IndexCpJadwalConfigMainData;
use App\Modules\Akademik\Domain\Support\Jadwal\CpJadwalConfigMainSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexCpJadwalConfigMainRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'key_config',
        'value_char',
        'value_int',
        'value_bool',
        'value_jam',
        'value_date',
        'label',
    ];

    private const RANGE_FIELD_RULES = [
        'value_int' => ['sometimes', 'nullable', 'integer'],
        'value_date' => ['sometimes', 'nullable', 'date'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'value_bool',
            'search_value_bool',
        ]);
    }

    public function rules(): array
    {
        return [
            'key_config' => ['sometimes', 'nullable', 'string', 'max:50'],
            'value_char' => ['sometimes', 'nullable', 'string', 'max:50'],
            'value_int' => ['sometimes', 'nullable', 'integer'],
            'value_bool' => ['sometimes', 'nullable', 'boolean'],
            'value_jam' => ['sometimes', 'nullable'],
            'value_date' => ['sometimes', 'nullable', 'date'],
            'label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_key_config' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_value_char' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_value_int' => ['sometimes', 'nullable', 'integer'],
            'search_value_bool' => ['sometimes', 'nullable', 'boolean'],
            'search_value_jam' => ['sometimes', 'nullable'],
            'search_value_date' => ['sometimes', 'nullable', 'date'],
            'search_label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_from_value_int' => ['sometimes', 'nullable', 'integer'],
            'search_to_value_int' => ['sometimes', 'nullable', 'integer'],
            'search_from_value_date' => ['sometimes', 'nullable', 'date'],
            'search_to_value_date' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexCpJadwalConfigMainData
    {
        return new IndexCpJadwalConfigMainData(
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

        foreach (CpJadwalConfigMainSearchCatalog::searchableKeys() as $field) {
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