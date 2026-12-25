<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Core\Shared\Traits\NormalizesBooleanRequestInput;
use App\Modules\Akademik\Application\DTO\Penilaian\IndexStudiTranskripData;
use App\Modules\Akademik\Domain\Support\Penilaian\StudiTranskripSearchCatalog;
use Illuminate\Foundation\Http\FormRequest;

final class IndexStudiTranskripRequest extends FormRequest
{
    use NormalizesBooleanRequestInput;

    private const FILTERABLE_FIELDS = [
        'id_mahasiswa',
        'nomor_ijasah',
        'nomor_transkrip',
        'tgl_lulus',
        'total_sks',
        'ipk',
        'judul_ind',
        'judul_en',
        'kota',
        'tanggal',
        'ketua_baak',
        'nidn_baak',
        'is_final',
        'jalur',
        'bimbingan_awal',
        'bimbingan_akhir',
        'keterangan',
        'skhun',
        'no_peserta_ujian',
        'sert_prof',
        'a_pindah_mhs_asing',
        'id_pt_asal',
        'id_prodi_asal',
        'bidang_mayor',
        'bidang_minor',
        'no_sertifikat_profesi',
    ];

    private const RANGE_FIELD_RULES = [
        'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
        'tgl_lulus' => ['sometimes', 'nullable', 'date'],
        'total_sks' => ['sometimes', 'nullable', 'integer'],
        'ipk' => ['sometimes', 'nullable', 'numeric'],
        'tanggal' => ['sometimes', 'nullable', 'date'],
        'jalur' => ['sometimes', 'nullable', 'integer'],
        'bimbingan_awal' => ['sometimes', 'nullable', 'date'],
        'bimbingan_akhir' => ['sometimes', 'nullable', 'date'],
        'id_pt_asal' => ['sometimes', 'nullable', 'integer'],
        'id_prodi_asal' => ['sometimes', 'nullable', 'integer'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeBooleanInputs([
            'is_final',
            'search_is_final',
        ]);
    }

    public function rules(): array
    {
        return [
            'student_key' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'nomor_ijasah' => ['sometimes', 'nullable', 'string', 'max:30'],
            'nomor_transkrip' => ['sometimes', 'nullable', 'string', 'max:30'],
            'tgl_lulus' => ['sometimes', 'nullable', 'date'],
            'total_sks' => ['sometimes', 'nullable', 'integer'],
            'ipk' => ['sometimes', 'nullable', 'numeric'],
            'judul_ind' => ['sometimes', 'nullable', 'string', 'max:300'],
            'judul_en' => ['sometimes', 'nullable', 'string', 'max:300'],
            'kota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'ketua_baak' => ['sometimes', 'nullable', 'string', 'max:50'],
            'nidn_baak' => ['sometimes', 'nullable', 'string', 'max:20'],
            'is_final' => ['sometimes', 'nullable', 'boolean'],
            'jalur' => ['sometimes', 'nullable', 'integer'],
            'bimbingan_awal' => ['sometimes', 'nullable', 'date'],
            'bimbingan_akhir' => ['sometimes', 'nullable', 'date'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'skhun' => ['sometimes', 'nullable', 'string', 'max:100'],
            'no_peserta_ujian' => ['sometimes', 'nullable', 'string', 'max:50'],
            'sert_prof' => ['sometimes', 'nullable', 'string', 'max:50'],
            'a_pindah_mhs_asing' => ['sometimes', 'nullable', 'string', 'max:300'],
            'id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'id_prodi_asal' => ['sometimes', 'nullable', 'integer'],
            'bidang_mayor' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bidang_minor' => ['sometimes', 'nullable', 'string', 'max:100'],
            'no_sertifikat_profesi' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_nomor_ijasah' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_nomor_transkrip' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_tgl_lulus' => ['sometimes', 'nullable', 'date'],
            'search_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_judul_ind' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_judul_en' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_kota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_ketua_baak' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_nidn_baak' => ['sometimes', 'nullable', 'string', 'max:20'],
            'search_is_final' => ['sometimes', 'nullable', 'boolean'],
            'search_jalur' => ['sometimes', 'nullable', 'integer'],
            'search_bimbingan_awal' => ['sometimes', 'nullable', 'date'],
            'search_bimbingan_akhir' => ['sometimes', 'nullable', 'date'],
            'search_keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_skhun' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_no_peserta_ujian' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_sert_prof' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_a_pindah_mhs_asing' => ['sometimes', 'nullable', 'string', 'max:300'],
            'search_id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'search_id_prodi_asal' => ['sometimes', 'nullable', 'integer'],
            'search_bidang_mayor' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_bidang_minor' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_no_sertifikat_profesi' => ['sometimes', 'nullable', 'string', 'max:50'],
            'search_id_prodi' => ['sometimes', 'nullable', 'integer'],
            'search_id_periode_masuk' => ['sometimes', 'nullable', 'integer'],
            'search_nim' => ['sometimes', 'nullable', 'string', 'max:30'],
            'search_nama' => ['sometimes', 'nullable', 'string', 'max:100'],
            'search_from_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'search_from_tgl_lulus' => ['sometimes', 'nullable', 'date'],
            'search_to_tgl_lulus' => ['sometimes', 'nullable', 'date'],
            'search_from_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_to_total_sks' => ['sometimes', 'nullable', 'integer'],
            'search_from_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_to_ipk' => ['sometimes', 'nullable', 'numeric'],
            'search_from_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_to_tanggal' => ['sometimes', 'nullable', 'date'],
            'search_from_jalur' => ['sometimes', 'nullable', 'integer'],
            'search_to_jalur' => ['sometimes', 'nullable', 'integer'],
            'search_from_bimbingan_awal' => ['sometimes', 'nullable', 'date'],
            'search_to_bimbingan_awal' => ['sometimes', 'nullable', 'date'],
            'search_from_bimbingan_akhir' => ['sometimes', 'nullable', 'date'],
            'search_to_bimbingan_akhir' => ['sometimes', 'nullable', 'date'],
            'search_from_id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_pt_asal' => ['sometimes', 'nullable', 'integer'],
            'search_from_id_prodi_asal' => ['sometimes', 'nullable', 'integer'],
            'search_to_id_prodi_asal' => ['sometimes', 'nullable', 'integer'],
            'search' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'nullable', 'string'],
            'sort_direction' => ['sometimes', 'nullable', 'in:asc,desc'],
            'sort_order' => ['sometimes', 'nullable', 'in:asc,desc'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function studentKey(): ?string
    {
        $value = trim((string) $this->validated('student_key'));

        return $value === '' ? null : $value;
    }

    public function toData(): IndexStudiTranskripData
    {
        return new IndexStudiTranskripData(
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

        foreach (StudiTranskripSearchCatalog::searchableKeys() as $field) {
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
