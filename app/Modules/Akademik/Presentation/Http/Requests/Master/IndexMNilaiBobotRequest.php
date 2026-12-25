<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Master\IndexMNilaiBobotData;
use App\Modules\Akademik\Domain\Support\Master\MNilaiBobotSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMNilaiBobotRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'nilai_min',
        'nilai_max',
        'bobot',
        'grade',
        'predikat_ind',
        'predikat_eng',
        'is_lulus',
        'tgl_mulai',
        'tgl_akhir',
        'id_prodi',
        'id_feeder',
        'is_upload',
    ];

    private const RANGE_FIELD_RULES = [
        'nilai_min' => ['sometimes', 'nullable', 'numeric'],
        'nilai_max' => ['sometimes', 'nullable', 'numeric'],
        'bobot' => ['sometimes', 'nullable', 'numeric'],
        'tgl_mulai' => ['sometimes', 'nullable', 'date'],
        'tgl_akhir' => ['sometimes', 'nullable', 'date'],
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_lulus',
            'search_is_lulus',
            'is_upload',
            'search_is_upload',
        ]);
    }

    public function rules(): array
    {
        return [
            'nilai_min' => ['sometimes', 'nullable', 'numeric'],
            'nilai_max' => ['sometimes', 'nullable', 'numeric'],
            'bobot' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'predikat_ind' => ['sometimes', 'nullable', 'string', 'max:30'],
            'predikat_eng' => ['sometimes', 'nullable', 'string', 'max:30'],
            'is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_nilai_min' => ['sometimes', 'nullable', 'numeric'],
            'search_nilai_max' => ['sometimes', 'nullable', 'numeric'],
            'search_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'search_predikat_ind' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_predikat_eng' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'search_tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'search_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_from_nilai_min' => ['sometimes', 'nullable', 'numeric'],
            'search_to_nilai_min' => ['sometimes', 'nullable', 'numeric'],
            'search_from_nilai_max' => ['sometimes', 'nullable', 'numeric'],
            'search_to_nilai_max' => ['sometimes', 'nullable', 'numeric'],
            'search_from_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_to_bobot' => ['sometimes', 'nullable', 'numeric'],
            'search_from_tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'search_from_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMNilaiBobotData
    {
        return new IndexMNilaiBobotData(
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

        foreach (MNilaiBobotSearchCatalog::searchableKeys() as $field) {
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
