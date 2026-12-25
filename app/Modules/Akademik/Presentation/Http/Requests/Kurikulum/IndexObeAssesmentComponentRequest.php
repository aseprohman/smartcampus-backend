<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeAssesmentComponentData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeAssesmentComponentSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexObeAssesmentComponentRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_obe_rps',
        'id_obe_metode_assesment',
        'bobot_nilai_akhir',
        'skor_maksimal',
        'is_rubric_based',
        'is_group_task',
    ];

    private const RANGE_FIELD_RULES = [
        'id_obe_rps' => ['sometimes', 'nullable', 'integer'],
        'id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
        'bobot_nilai_akhir' => ['sometimes', 'nullable', 'numeric'],
        'skor_maksimal' => ['sometimes', 'nullable', 'numeric'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_rubric_based',
            'search_is_rubric_based',
            'is_group_task',
            'search_is_group_task',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'bobot_nilai_akhir' => ['sometimes', 'nullable', 'numeric'],
            'skor_maksimal' => ['sometimes', 'nullable', 'numeric'],
            'is_rubric_based' => ['sometimes', 'nullable', 'boolean'],
            'is_group_task' => ['sometimes', 'nullable', 'boolean'],
            'search_id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'search_id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'search_bobot_nilai_akhir' => ['sometimes', 'nullable', 'numeric'],
            'search_skor_maksimal' => ['sometimes', 'nullable', 'numeric'],
            'search_is_rubric_based' => ['sometimes', 'nullable', 'boolean'],
            'search_is_group_task' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'search_from_bobot_nilai_akhir' => ['sometimes', 'nullable', 'numeric'],
            'search_to_bobot_nilai_akhir' => ['sometimes', 'nullable', 'numeric'],
            'search_from_skor_maksimal' => ['sometimes', 'nullable', 'numeric'],
            'search_to_skor_maksimal' => ['sometimes', 'nullable', 'numeric'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeAssesmentComponentData
    {
        return new IndexObeAssesmentComponentData(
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

        foreach (ObeAssesmentComponentSearchCatalog::searchableKeys() as $field) {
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