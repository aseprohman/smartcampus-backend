<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\UpdateStudiTranskripData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateStudiTranskripRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_final')) {
            $normalizedIsFinal = filter_var(
                $this->input('is_final'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsFinal !== null) {
                $this->merge([
                    'is_final' => $normalizedIsFinal,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('studiTranskripId');

        return [
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at'), Rule::unique('studi_transkrip', 'id_mahasiswa')->ignore($entityId, 'id')->whereNull('deleted_at')],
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

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateStudiTranskripData
    {
        return new UpdateStudiTranskripData(
            attributes: array_filter([
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
                'nomor_ijasah' => $this->validated('nomor_ijasah', null),
                'nomor_transkrip' => $this->validated('nomor_transkrip', null),
                'tgl_lulus' => $this->validated('tgl_lulus', null),
                'total_sks' => $this->validated('total_sks', null),
                'ipk' => $this->validated('ipk', null),
                'judul_ind' => $this->validated('judul_ind', null),
                'judul_en' => $this->validated('judul_en', null),
                'kota' => $this->validated('kota', null),
                'tanggal' => $this->validated('tanggal', null),
                'ketua_baak' => $this->validated('ketua_baak', null),
                'nidn_baak' => $this->validated('nidn_baak', null),
                'is_final' => $this->validated('is_final', null),
                'jalur' => $this->validated('jalur', null),
                'bimbingan_awal' => $this->validated('bimbingan_awal', null),
                'bimbingan_akhir' => $this->validated('bimbingan_akhir', null),
                'keterangan' => $this->validated('keterangan', null),
                'skhun' => $this->validated('skhun', null),
                'no_peserta_ujian' => $this->validated('no_peserta_ujian', null),
                'sert_prof' => $this->validated('sert_prof', null),
                'a_pindah_mhs_asing' => $this->validated('a_pindah_mhs_asing', null),
                'id_pt_asal' => $this->validated('id_pt_asal', null),
                'id_prodi_asal' => $this->validated('id_prodi_asal', null),
                'bidang_mayor' => $this->validated('bidang_mayor', null),
                'bidang_minor' => $this->validated('bidang_minor', null),
                'no_sertifikat_profesi' => $this->validated('no_sertifikat_profesi', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}