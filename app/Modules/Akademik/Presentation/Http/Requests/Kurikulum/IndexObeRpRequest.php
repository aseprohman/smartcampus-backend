<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\IndexObeRpData;
use App\Modules\Akademik\Domain\Support\Kurikulum\ObeRpSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexObeRpRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_kurikulum_matkul',
        'id_tahun_akademik',
        'id_dosen_staff_penyusun',
        'kode_dokumen',
        'versi',
        'deskripsi',
        'pustaka',
        'status',
        'id_dosen_staff_approved_by',
        'search_id_kurikulum',
        'approved_at',
    ];

    private const RANGE_FIELD_RULES = [
        'id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'id_dosen_staff_penyusun' => ['sometimes', 'nullable', 'integer'],
        'id_dosen_staff_approved_by' => ['sometimes', 'nullable', 'integer'],
        'approved_at' => ['sometimes', 'nullable', 'date'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_kurikulum' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'id_dosen_staff_penyusun' => ['sometimes', 'nullable', 'integer'],
            'kode_dokumen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'versi' => ['sometimes', 'nullable', 'string', 'max:20'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'pustaka' => ['sometimes', 'nullable', 'array'],
            'status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'id_dosen_staff_approved_by' => ['sometimes', 'nullable', 'integer'],
            'approved_at' => ['sometimes', 'nullable', 'date'],
            'search_id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_id_dosen_staff_penyusun' => ['sometimes', 'nullable', 'integer'],
            'search_kode_dokumen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_versi' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'search_pustaka' => ['sometimes', 'nullable', 'array'],
            'search_status' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_id_dosen_staff_approved_by' => ['sometimes', 'nullable', 'integer'],
            'search_approved_at' => ['sometimes', 'nullable', 'date'],
            'search_from_id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_kurikulum_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_dosen_staff_penyusun' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen_staff_penyusun' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_dosen_staff_approved_by' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen_staff_approved_by' => ['sometimes', 'nullable', 'integer'],
            'search_from_approved_at' => ['sometimes', 'nullable', 'date'],
            'search_to_approved_at' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexObeRpData
    {
        return new IndexObeRpData(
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

        foreach (ObeRpSearchCatalog::searchableKeys() as $field) {
            $value = $this->validated('search_' . $field, null);

            if ($value !== null && $value !== '' && $value !== []) {
                $filters[$field] = ['search' => $value];
            }
        }

        foreach (array_keys(self::RANGE_FIELD_RULES) as $field) {
            $from = $this->validated('search_from_' . $field, null);
            $to = $this->validated('search_to_' . $field, null);

            if ($from === null && $to === null) {
                continue;
            }

            $filters[$field] = array_filter([
                'from' => $from,
                'to' => $to,
            ], static fn(mixed $value): bool => $value !== null && $value !== '');
        }

        return $filters;
    }
}
