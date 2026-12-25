<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\IndexDosenPenugasanData;
use App\Modules\Akademik\Domain\Support\Dosen\DosenPenugasanSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;


final class IndexDosenPenugasanRequest extends FormRequest
{
    private const FILTERABLE_FIELDS = [
        'id_dosen',
        'nomor',
        'tanggal',
        'tanggal_mulai',
        'tahun',
        'tgl_create',
        'tgl_ptk_keluar',
        'id_stat_pegawai',
        'id_jns_keluar',
        'id_ikatan_kerja',
        'id_registrasi_dosen',
        'id_prodi',
    ];

    private const RANGE_FIELD_RULES = [
        'id_dosen' => ['sometimes', 'nullable', 'integer'],
        'tanggal' => ['sometimes', 'nullable', 'date'],
        'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
        'tahun' => ['sometimes', 'nullable', 'integer'],
        'tgl_create' => ['sometimes', 'nullable', 'date'],
        'tgl_ptk_keluar' => ['sometimes', 'nullable', 'date'],
        'id_stat_pegawai' => ['sometimes', 'nullable', 'integer'],
        'id_jns_keluar' => ['sometimes', 'nullable', 'integer'],
        'id_ikatan_kerja' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }



    public function rules(): array
    {
        return [
            'id_dosen' => ['sometimes', 'nullable', 'integer'],
            'nomor' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'tahun' => ['sometimes', 'nullable', 'integer'],
            'tgl_create' => ['sometimes', 'nullable', 'date'],
            'tgl_ptk_keluar' => ['sometimes', 'nullable', 'date'],
            'id_stat_pegawai' => ['sometimes', 'nullable', 'integer'],
            'id_jns_keluar' => ['sometimes', 'nullable', 'integer'],
            'id_ikatan_kerja' => ['sometimes', 'nullable', 'integer'],
            'id_registrasi_dosen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_prodi' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_nomor' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'search_tahun' => ['sometimes', 'nullable', 'integer'],
            'search_tgl_create' => ['sometimes', 'nullable', 'date'],
            'search_tgl_ptk_keluar' => ['sometimes', 'nullable', 'date'],
            'search_id_stat_pegawai' => ['sometimes', 'nullable', 'integer'],
            'search_id_jns_keluar' => ['sometimes', 'nullable', 'integer'],
            'search_id_ikatan_kerja' => ['sometimes', 'nullable', 'integer'],
            'search_id_registrasi_dosen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_prodi' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_from_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen' => ['sometimes', 'nullable', 'integer'],
            'search_from_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_from_tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'search_from_tahun' => ['sometimes', 'nullable', 'integer'],
            'search_to_tahun' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_create' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_create' => ['sometimes', 'nullable', 'date'],
            'search_from_tgl_ptk_keluar' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_ptk_keluar' => ['sometimes', 'nullable', 'date'],
            'search_from_id_stat_pegawai' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_stat_pegawai' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_jns_keluar' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jns_keluar' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_ikatan_kerja' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_ikatan_kerja' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexDosenPenugasanData
    {
        return new IndexDosenPenugasanData(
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

        foreach (DosenPenugasanSearchCatalog::searchableKeys() as $field) {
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