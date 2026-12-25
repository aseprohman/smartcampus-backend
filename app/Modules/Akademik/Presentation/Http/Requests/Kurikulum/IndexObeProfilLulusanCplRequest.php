<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeProfilLulusanCplData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeProfilLulusanCplSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexObeProfilLulusanCplRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_obe_profil_lulusan',
        'id_obe_cpl',
        'mKurikulumId',
        'bobot_kontribusi',
    ];

    private const RANGE_FIELD_RULES = [
        'id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
        'id_obe_cpl' => ['sometimes', 'nullable', 'integer'],
        'bobot_kontribusi' => ['sometimes', 'nullable', 'numeric'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'id_obe_cpl' => ['sometimes', 'nullable', 'integer'],
            'mKurikulumId' => ['sometimes', 'nullable', 'integer'],
            'bobot_kontribusi' => ['sometimes', 'nullable', 'numeric'],
            'search_id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_id_obe_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_bobot_kontribusi' => ['sometimes', 'nullable', 'numeric'],
            'search_from_id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_profil_lulusan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_obe_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_obe_cpl' => ['sometimes', 'nullable', 'integer'],
            'search_from_bobot_kontribusi' => ['sometimes', 'nullable', 'numeric'],
            'search_to_bobot_kontribusi' => ['sometimes', 'nullable', 'numeric'],
            'search_deskripsi' => ['sometimes', 'nullable', 'string'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeProfilLulusanCplData
    {
        return new IndexObeProfilLulusanCplData(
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

        foreach (ObeProfilLulusanCplSearchCatalog::searchableKeys() as $field) {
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
