<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeCplData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeCplSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexObeCplRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_kurikulum',
        'kode',
        'id_obe_kategori',
        'deskripsi',
        'level_kkni',
        'taksonomi',
        'urutan',
        'is_active',
    ];

    private const RANGE_FIELD_RULES = [
        'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
        'id_obe_kategori' => ['sometimes', 'nullable', 'integer'],
        'level_kkni' => ['sometimes', 'nullable', 'integer'],
        'urutan' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_active',
            'search_is_active',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'kode' => ['sometimes', 'nullable', 'string', 'max:30'],
            'id_obe_kategori' => ['sometimes', 'nullable', 'integer'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'level_kkni' => ['sometimes', 'nullable', 'integer'],
            'taksonomi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'urutan' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_kode' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_id_obe_kategori' => ['sometimes', 'nullable', 'integer'],
            'search_deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'search_level_kkni' => ['sometimes', 'nullable', 'integer'],
            'search_taksonomi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_urutan' => ['sometimes', 'nullable', 'integer'],
            'search_is_active' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_kategori' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_kategori' => ['sometimes', 'nullable', 'integer'],
            'search_from_level_kkni' => ['sometimes', 'nullable', 'integer'],
            'search_to_level_kkni' => ['sometimes', 'nullable', 'integer'],
            'search_from_urutan' => ['sometimes', 'nullable', 'integer'],
            'search_to_urutan' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeCplData
    {
        return new IndexObeCplData(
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

        foreach (ObeCplSearchCatalog::searchableKeys() as $field) {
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