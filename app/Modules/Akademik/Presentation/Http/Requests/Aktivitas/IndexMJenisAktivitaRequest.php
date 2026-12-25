<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Aktivitas\IndexMJenisAktivitaData;
use App\Modules\Akademik\Domain\Support\Aktivitas\MJenisAktivitaSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMJenisAktivitaRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'jenis_aktivitas',
        'kampus_merdeka',
        'id_feeder',
        'is_mbkm',
    ];

    private const RANGE_FIELD_RULES = [
        'id_feeder' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'kampus_merdeka',
            'search_kampus_merdeka',
            'is_mbkm',
            'search_is_mbkm',
        ]);
    }

    public function rules(): array
    {
        return [
            'jenis_aktivitas' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'integer'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'search_jenis_aktivitas' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_kampus_merdeka' => ['sometimes', 'nullable', 'boolean'],
            'search_id_feeder' => ['sometimes', 'nullable', 'integer'],
            'search_is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_feeder' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_feeder' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMJenisAktivitaData
    {
        return new IndexMJenisAktivitaData(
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

        foreach (MJenisAktivitaSearchCatalog::searchableKeys() as $field) {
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
