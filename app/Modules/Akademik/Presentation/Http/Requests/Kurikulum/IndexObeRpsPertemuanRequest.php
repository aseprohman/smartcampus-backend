<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeRpsPertemuanData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpsPertemuanSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexObeRpsPertemuanRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_obe_rps',
        'minggu_ke',
        'materi',
        'metode',
        'aktivitas',
        'estimasi_waktu',
        'is_assesment',
        'id_obe_metode_assesment',
        'is_group_based',
        'is_rubric_based',
    ];

    private const RANGE_FIELD_RULES = [
        'id_obe_rps' => ['sometimes', 'nullable', 'integer'],
        'minggu_ke' => ['sometimes', 'nullable', 'integer'],
        'estimasi_waktu' => ['sometimes', 'nullable', 'integer'],
        'id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_assesment',
            'search_is_assesment',
            'is_group_based',
            'search_is_group_based',
            'is_rubric_based',
            'search_is_rubric_based',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'minggu_ke' => ['sometimes', 'nullable', 'integer'],
            'materi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'metode' => ['sometimes', 'nullable', 'string', 'max:200'],
            'aktivitas' => ['sometimes', 'nullable', 'string', 'max:500'],
            'estimasi_waktu' => ['sometimes', 'nullable', 'integer'],
            'is_assesment' => ['sometimes', 'nullable', 'boolean'],
            'id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'is_group_based' => ['sometimes', 'nullable', 'boolean'],
            'is_rubric_based' => ['sometimes', 'nullable', 'boolean'],
            'search_id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'search_minggu_ke' => ['sometimes', 'nullable', 'integer'],
            'search_materi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'search_metode' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_aktivitas' => ['sometimes', 'nullable', 'string', 'max:500'],
            'search_estimasi_waktu' => ['sometimes', 'nullable', 'integer'],
            'search_is_assesment' => ['sometimes', 'nullable', 'boolean'],
            'search_id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'search_is_group_based' => ['sometimes', 'nullable', 'boolean'],
            'search_is_rubric_based' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_rps' => ['sometimes', 'nullable', 'integer'],
            'search_from_minggu_ke' => ['sometimes', 'nullable', 'integer'],
            'search_to_minggu_ke' => ['sometimes', 'nullable', 'integer'],
            'search_from_estimasi_waktu' => ['sometimes', 'nullable', 'integer'],
            'search_to_estimasi_waktu' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_metode_assesment' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeRpsPertemuanData
    {
        return new IndexObeRpsPertemuanData(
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

        foreach (ObeRpsPertemuanSearchCatalog::searchableKeys() as $field) {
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