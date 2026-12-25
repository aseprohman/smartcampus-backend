<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\IndexDosenMengajarData;
use App\Modules\Akademik\Domain\Support\Dosen\DosenMengajarSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexDosenMengajarRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_dosen',
        'id_tahun_akademik',
        'id_matkul',
        'id_jadwal_kelas_matkul',
        'nama_kelas',
        'rencana_pertemuan',
        'realisasi_pertemuan',
    ];

    private const RANGE_FIELD_RULES = [
        'id_dosen' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
        'rencana_pertemuan' => ['sometimes', 'nullable', 'integer'],
        'realisasi_pertemuan' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_dosen' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'nama_kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'rencana_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'realisasi_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_nama_kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_rencana_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_realisasi_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_rencana_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_to_rencana_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_from_realisasi_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search_to_realisasi_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexDosenMengajarData
    {
        return new IndexDosenMengajarData(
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

        foreach (DosenMengajarSearchCatalog::searchableKeys() as $field) {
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