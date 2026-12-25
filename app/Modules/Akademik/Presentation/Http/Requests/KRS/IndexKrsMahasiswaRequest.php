<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Application\DTO\KRS\IndexKrsMahasiswaData;
use App\Modules\Akademik\Domain\Support\KRS\KrsMahasiswaSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use App\Core\Shared\Traits\NormalizesBooleanRequestInput;


final class IndexKrsMahasiswaRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_prodi',
        'id_mahasiswa',
        'id_tahun_akademik',
        'is_approve',
        'is_mbkm',
        'keterangan',
        'tgl_approve',
        'status',
    ];

    private const RANGE_FIELD_RULES = [
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'tgl_approve' => ['sometimes', 'nullable', 'date'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_approve',
            'search_is_approve',
            'is_mbkm',
            'search_is_mbkm',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'is_approve' => ['sometimes', 'nullable', 'boolean'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'tgl_approve' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'nullable'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_is_approve' => ['sometimes', 'nullable', 'boolean'],
            'search_is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'search_keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_tgl_approve' => ['sometimes', 'nullable', 'date'],
            'search_status' => ['sometimes', 'nullable'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_approve' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_approve' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexKrsMahasiswaData
    {
        return new IndexKrsMahasiswaData(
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

        foreach (KrsMahasiswaSearchCatalog::searchableKeys() as $field) {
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