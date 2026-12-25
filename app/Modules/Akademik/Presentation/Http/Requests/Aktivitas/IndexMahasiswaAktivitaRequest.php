<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Aktivitas\IndexMahasiswaAktivitaData;
use App\Modules\Akademik\Domain\Support\Aktivitas\MahasiswaAktivitaSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexMahasiswaAktivitaRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'is_flagship',
        'is_kelompok',
        'id_jenis_aktivitas',
        'id_prodi',
        'id_tahun_akademik',
        'judul',
        'keterangan',
        'lokasi',
        'sk_tugas',
        'tanggal_sk_tugas',
        'tanggal_mulai',
        'tanggal_selesai',
        'id_feeder',
        'is_approved',
        'datas',
        'is_mbkm',
        'jenis_anggota',
        'is_upload',
    ];

    private const RANGE_FIELD_RULES = [
        'id_jenis_aktivitas' => ['sometimes', 'nullable', 'integer'],
        'id_prodi' => ['sometimes', 'nullable', 'integer'],
        'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
        'tanggal_sk_tugas' => ['sometimes', 'nullable', 'date'],
        'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
        'tanggal_selesai' => ['sometimes', 'nullable', 'date'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_flagship',
            'search_is_flagship',
            'is_kelompok',
            'search_is_kelompok',
            'is_approved',
            'search_is_approved',
            'is_mbkm',
            'search_is_mbkm',
            'is_upload',
            'search_is_upload',
        ]);
    }

    public function rules(): array
    {
        return [
            'is_flagship' => ['sometimes', 'nullable', 'boolean'],
            'is_kelompok' => ['sometimes', 'nullable', 'boolean'],
            'id_jenis_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'id_prodi' => ['sometimes', 'nullable', 'integer'],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'judul' => ['sometimes', 'nullable', 'string', 'max:700'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'lokasi' => ['sometimes', 'nullable', 'string', 'max:300'],
            'sk_tugas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tanggal_sk_tugas' => ['sometimes', 'nullable', 'date'],
            'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'tanggal_selesai' => ['sometimes', 'nullable', 'date'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_approved' => ['sometimes', 'nullable', 'boolean'],
            'datas' => ['sometimes', 'nullable', 'array'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'jenis_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_is_flagship' => ['sometimes', 'nullable', 'boolean'],
            'search_is_kelompok' => ['sometimes', 'nullable', 'boolean'],
            'search_id_jenis_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_judul' => ['sometimes', 'nullable', 'string', 'max:700'],
            'search_keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_lokasi' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_sk_tugas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_tanggal_sk_tugas' => ['sometimes', 'nullable', 'date'],
            'search_tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'search_tanggal_selesai' => ['sometimes', 'nullable', 'date'],
            'search_id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_approved' => ['sometimes', 'nullable', 'boolean'],
            'search_datas' => ['sometimes', 'nullable', 'array'],
            'search_is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'search_jenis_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_is_upload' => ['sometimes', 'nullable', 'boolean'],
            'search_from_id_jenis_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jenis_aktivitas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_from_tanggal_sk_tugas' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal_sk_tugas' => ['sometimes', 'nullable', 'date'],
            'search_from_tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'search_from_tanggal_selesai' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal_selesai' => ['sometimes', 'nullable', 'date'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexMahasiswaAktivitaData
    {
        return new IndexMahasiswaAktivitaData(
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

        foreach (MahasiswaAktivitaSearchCatalog::searchableKeys() as $field) {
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
