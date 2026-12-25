<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeMetodeAssesmentData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeMetodeAssesmentSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexObeMetodeAssesmentRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'metode',
        'deskripsi',
        'is_lock',
    ];

    private const RANGE_FIELD_RULES = [
        // No range-searchable columns detected from schema.
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_lock',
            'search_is_lock',
        ]);
    }

    public function rules(): array
    {
        return [
            'metode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:300'],
            'is_lock' => ['sometimes', 'nullable', 'boolean'],
            'search_metode' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_deskripsi' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_is_lock' => ['sometimes', 'nullable', 'boolean'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeMetodeAssesmentData
    {
        return new IndexObeMetodeAssesmentData(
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

        foreach (ObeMetodeAssesmentSearchCatalog::searchableKeys() as $field) {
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