<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeRpsPertemuanCpmkData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanCpmkSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexObeRpsPertemuanCpmkRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_obe_rps_pertemuan',
        'id_obe_cpmk_cpl',
        'id_obe_sub_cpmk',
    ];

    private const RANGE_FIELD_RULES = [
        'id_obe_rps_pertemuan' => ['sometimes', 'nullable', 'integer'],
        'id_obe_cpmk_cpl' => ['sometimes', 'nullable', 'integer'],
        'id_obe_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_obe_rps_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'id_obe_cpmk_cpl' => ['sometimes', 'nullable', 'integer'],
            'id_obe_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_id_obe_rps_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_id_obe_cpmk_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_id_obe_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_rps_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_rps_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_cpmk_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_cpmk_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_sub_cpmk' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeRpsPertemuanCpmkData
    {
        return new IndexObeRpsPertemuanCpmkData(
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

        foreach (ObeRpsPertemuanCpmkSearchCatalog::searchableKeys() as $field) {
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