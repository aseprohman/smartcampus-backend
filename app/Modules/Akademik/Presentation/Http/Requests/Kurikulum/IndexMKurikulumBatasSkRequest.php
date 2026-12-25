<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexMKurikulumBatasSkData;
use App\Modules\Akademik\Domain\Support\Kurikulum\MKurikulumBatasSkSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexMKurikulumBatasSkRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_kurikulum',
        'ipk_start',
        'ipk_end',
        'jml_sks',
        'keterangan',
    ];

    private const RANGE_FIELD_RULES = [
        'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
        'ipk_start' => ['sometimes', 'nullable', 'numeric'],
        'ipk_end' => ['sometimes', 'nullable', 'numeric'],
        'jml_sks' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'ipk_start' => ['sometimes', 'nullable', 'numeric'],
            'ipk_end' => ['sometimes', 'nullable', 'numeric'],
            'jml_sks' => ['sometimes', 'nullable', 'integer'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_ipk_start' => ['sometimes', 'nullable', 'numeric'],
            'search_ipk_end' => ['sometimes', 'nullable', 'numeric'],
            'search_jml_sks' => ['sometimes', 'nullable', 'integer'],
            'search_keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_from_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'search_from_ipk_start' => ['sometimes', 'nullable', 'numeric'],
            'search_to_ipk_start' => ['sometimes', 'nullable', 'numeric'],
            'search_from_ipk_end' => ['sometimes', 'nullable', 'numeric'],
            'search_to_ipk_end' => ['sometimes', 'nullable', 'numeric'],
            'search_from_jml_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_jml_sks' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMKurikulumBatasSkData
    {
        return new IndexMKurikulumBatasSkData(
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

        foreach (MKurikulumBatasSkSearchCatalog::searchableKeys() as $field) {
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