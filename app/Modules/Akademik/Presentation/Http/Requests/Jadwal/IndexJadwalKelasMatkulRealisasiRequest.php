<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Jadwal\IndexJadwalKelasMatkulRealisasiData;
use App\Modules\Akademik\Domain\Support\Jadwal\JadwalKelasMatkulRealisasiSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexJadwalKelasMatkulRealisasiRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_jadwal_kelas_matkul',
        'id_jadwal_kelas_matkul_planning',
        'tanggal',
        'id_matkul',
        'sks',
        'id_ruangan',
        'jam_start',
        'jam_end',
        'id_dosen_pengawas',
        'is_uts',
        'is_uas',
        'is_online',
        'webinar',
        'id_zoom_meeting',
        'search_id_prodi',
        'search_id_prodi_kelas',
        'search_id_tahun_akademik'
    ];

    private const RANGE_FIELD_RULES = [
        'id_jadwal_kelas_matkul_planning' => ['sometimes', 'nullable', 'integer'],
        'tanggal' => ['sometimes', 'nullable', 'date'],
        'id_matkul' => ['sometimes', 'nullable', 'integer'],
        'sks' => ['sometimes', 'nullable', 'integer'],
        'id_ruangan' => ['sometimes', 'nullable', 'integer'],
        'id_dosen_pengawas' => ['sometimes', 'nullable', 'integer'],
        'id_zoom_meeting' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_uts',
            'search_is_uts',
            'is_uas',
            'search_is_uas',
            'is_online',
            'search_is_online',
        ]);
    }

    public function rules(): array
    {
        return [
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('jadwal_kelas_matkul', 'id')->whereNull('deleted_at')],
            'id_jadwal_kelas_matkul_planning' => ['sometimes', 'nullable', 'integer'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'id_matkul' => ['sometimes', 'nullable', 'integer'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'jam_start' => ['sometimes', 'nullable'],
            'jam_end' => ['sometimes', 'nullable'],
            'id_dosen_pengawas' => ['sometimes', 'nullable', 'integer'],
            'is_uts' => ['sometimes', 'nullable', 'boolean'],
            'is_uas' => ['sometimes', 'nullable', 'boolean'],
            'is_online' => ['sometimes', 'nullable', 'boolean'],
            'webinar' => ['sometimes', 'nullable', 'string', 'max:200'],
            'id_zoom_meeting' => ['sometimes', 'nullable', 'integer'],
            'search_id_jadwal_kelas_matkul_planning' => ['sometimes', 'nullable', 'integer'],
            'search_id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi_kelas' => ['sometimes', 'nullable', 'integer'],
            'search_id_tahun_akademik' => ['sometimes', 'nullable', 'integer'],
            'search_sks' => ['sometimes', 'nullable', 'integer'],
            'search_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_jam_start' => ['sometimes', 'nullable'],
            'search_jam_end' => ['sometimes', 'nullable'],
            'search_id_dosen_pengawas' => ['sometimes', 'nullable', 'integer'],
            'search_is_uts' => ['sometimes', 'nullable', 'boolean'],
            'search_is_uas' => ['sometimes', 'nullable', 'boolean'],
            'search_is_online' => ['sometimes', 'nullable', 'boolean'],
            'search_webinar' => ['sometimes', 'nullable', 'string', 'max:200'],
            'search_id_zoom_meeting' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_jadwal_kelas_matkul_planning' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_jadwal_kelas_matkul_planning' => ['sometimes', 'nullable', 'integer'],
            'search_from_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_from_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_matkul' => ['sometimes', 'nullable', 'integer'],
            'search_from_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_ruangan' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_dosen_pengawas' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_dosen_pengawas' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_zoom_meeting' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_zoom_meeting' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toData(): IndexJadwalKelasMatkulRealisasiData
    {
        return new IndexJadwalKelasMatkulRealisasiData(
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

        foreach (JadwalKelasMatkulRealisasiSearchCatalog::searchableKeys() as $field) {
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
