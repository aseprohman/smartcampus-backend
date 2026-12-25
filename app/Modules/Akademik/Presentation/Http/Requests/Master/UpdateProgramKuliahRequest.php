<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\UpdateProgramKuliahData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateProgramKuliahRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_active')) {
            $normalizedIsActive = filter_var(
                $this->input('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsActive !== null) {
                $this->merge([
                    'is_active' => $normalizedIsActive,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('programKuliahId');

        return [
            'id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'quotas' => ['sometimes', 'nullable', 'integer'],
            'info' => ['sometimes', 'nullable', 'array'],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi_kelas', 'id')->whereNull('deleted_at')],
            'id_kurikulum' => ['sometimes', 'nullable', 'integer', Rule::exists('m_kurikulum', 'id')->whereNull('deleted_at')],
            'target_mahasiswa' => ['sometimes', 'nullable', 'integer'],
            'jml_ikut_seleksi' => ['sometimes', 'nullable', 'integer'],
            'jml_lulus_seleksi' => ['sometimes', 'nullable', 'integer'],
            'jml_daftar_ulang' => ['sometimes', 'nullable', 'integer'],
            'jml_mundur' => ['sometimes', 'nullable', 'integer'],
            'jml_mgu_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'tgl_awal' => ['sometimes', 'nullable', 'date'],
            'tgl_akhir' => ['sometimes', 'nullable', 'date'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateProgramKuliahData
    {
        return new UpdateProgramKuliahData(
            attributes: array_filter([
                'id_prodi' => $this->validated('id_prodi', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'is_active' => $this->validated('is_active', null),
                'quotas' => $this->validated('quotas', null),
                'info' => $this->validated('info', null),
                'id_prodi_kelas' => $this->validated('id_prodi_kelas', null),
                'id_kurikulum' => $this->validated('id_kurikulum', null),
                'target_mahasiswa' => $this->validated('target_mahasiswa', null),
                'jml_ikut_seleksi' => $this->validated('jml_ikut_seleksi', null),
                'jml_lulus_seleksi' => $this->validated('jml_lulus_seleksi', null),
                'jml_daftar_ulang' => $this->validated('jml_daftar_ulang', null),
                'jml_mundur' => $this->validated('jml_mundur', null),
                'jml_mgu_pertemuan' => $this->validated('jml_mgu_pertemuan', null),
                'tgl_awal' => $this->validated('tgl_awal', null),
                'tgl_akhir' => $this->validated('tgl_akhir', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}