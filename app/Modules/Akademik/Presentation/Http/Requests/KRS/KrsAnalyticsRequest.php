<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Domain\Support\KRS\KrsAnalyticsSearchCatalog;
use App\Modules\Akademik\Domain\Support\KRS\KrsAnalyticsSortCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class KrsAnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'sort_by' => ['sometimes', 'nullable', Rule::in(KrsAnalyticsSortCatalog::sortableKeys())],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];

        foreach (KrsAnalyticsSearchCatalog::searchableKeys() as $field) {
            $rule = in_array($field, ['nim', 'nama'], true)
                ? ['sometimes', 'nullable', 'string', 'max:150']
                : ['sometimes', 'nullable', 'integer'];
            $rules[$field] = $rule;
            $rules['search_'.$field] = $rule;
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    public function toCriteria(): array
    {
        $filters = [];
        foreach (KrsAnalyticsSearchCatalog::searchableKeys() as $field) {
            $value = $this->validated('search_'.$field, $this->validated($field, null));
            if ($value !== null && $value !== '') {
                $filters[$field] = ['search' => $value];
            }
        }

        return [
            'filters' => $filters,
            'search' => $this->validated('search', null),
            'sort' => $this->resolvedSort(),
            'sort_by' => $this->validated('sort_by', null),
            'sort_direction' => $this->validated('sort_direction', $this->validated('sort_order', 'asc')),
            'page' => (int) $this->validated('page', 1),
            'per_page' => (int) $this->validated('per_page', 15),
        ];
    }

    /** @return array<string, string> */
    private function resolvedSort(): array
    {
        $sortBy = $this->validated('sort_by', null);
        if (! is_string($sortBy) || trim($sortBy) === '') {
            return [];
        }

        return [
            trim($sortBy) => strtolower((string) $this->validated('sort_direction', $this->validated('sort_order', 'asc'))) === 'desc'
                ? 'desc'
                : 'asc',
        ];
    }
}
