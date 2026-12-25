<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateMMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMMatkulRequest extends FormRequest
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

        if ($this->exists('ada_sap')) {
            $normalizedAdaSap = filter_var(
                $this->input('ada_sap'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedAdaSap !== null) {
                $this->merge([
                    'ada_sap' => $normalizedAdaSap,
                ]);
            }
        }

        if ($this->exists('ada_silabus')) {
            $normalizedAdaSilabus = filter_var(
                $this->input('ada_silabus'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedAdaSilabus !== null) {
                $this->merge([
                    'ada_silabus' => $normalizedAdaSilabus,
                ]);
            }
        }

        if ($this->exists('ada_bahan_ajar')) {
            $normalizedAdaBahanAjar = filter_var(
                $this->input('ada_bahan_ajar'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedAdaBahanAjar !== null) {
                $this->merge([
                    'ada_bahan_ajar' => $normalizedAdaBahanAjar,
                ]);
            }
        }

        if ($this->exists('ada_acara_praktek')) {
            $normalizedAdaAcaraPraktek = filter_var(
                $this->input('ada_acara_praktek'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedAdaAcaraPraktek !== null) {
                $this->merge([
                    'ada_acara_praktek' => $normalizedAdaAcaraPraktek,
                ]);
            }
        }

        if ($this->exists('ada_diktat')) {
            $normalizedAdaDiktat = filter_var(
                $this->input('ada_diktat'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedAdaDiktat !== null) {
                $this->merge([
                    'ada_diktat' => $normalizedAdaDiktat,
                ]);
            }
        }

        if ($this->exists('is_change')) {
            $normalizedIsChange = filter_var(
                $this->input('is_change'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsChange !== null) {
                $this->merge([
                    'is_change' => $normalizedIsChange,
                ]);
            }
        }

        if ($this->exists('is_matkul_praktikum')) {
            $normalizedIsMatkulPraktikum = filter_var(
                $this->input('is_matkul_praktikum'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsMatkulPraktikum !== null) {
                $this->merge([
                    'is_matkul_praktikum' => $normalizedIsMatkulPraktikum,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mMatkulId');

        return [
            'kode' => ['sometimes', 'nullable', 'string', 'max:20'],
            'nama_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:100'],
            'singkatan_matkul_ind' => ['sometimes', 'nullable', 'string', 'max:10'],
            'nama_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:100'],
            'singkatan_matkul_eng' => ['sometimes', 'nullable', 'string', 'max:10'],
            'sks_teori' => ['sometimes', 'nullable', 'integer'],
            'sks_praktikum' => ['sometimes', 'nullable', 'integer'],
            'sks_praktikum_lapangan' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'min_bobot' => ['sometimes', 'nullable', 'numeric'],
            'id_matkul_sifat' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul_sifat', 'id')->whereNull('deleted_at')],
            'id_matkul_kelompok' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul_kelompok', 'id')->whereNull('deleted_at')],
            'id_kurikulum_jenis' => ['sometimes', 'nullable', 'integer', Rule::exists('m_kurikulum_jenis', 'id')->whereNull('deleted_at')],
            'info' => ['sometimes', 'nullable', 'array'],
            'sks_simulasi' => ['sometimes', 'nullable', 'integer'],
            'min_ipk' => ['sometimes', 'nullable', 'numeric'],
            'jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'ada_sap' => ['sometimes', 'nullable', 'boolean'],
            'ada_silabus' => ['sometimes', 'nullable', 'boolean'],
            'ada_bahan_ajar' => ['sometimes', 'nullable', 'boolean'],
            'ada_acara_praktek' => ['sometimes', 'nullable', 'boolean'],
            'ada_diktat' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_change' => ['sometimes', 'nullable', 'boolean'],
            'id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'is_wajib' => ['sometimes', 'nullable', 'integer'],
            'is_matkul_praktikum' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMMatkulData
    {
        return new UpdateMMatkulData(
            attributes: array_filter([
                'kode' => $this->validated('kode', null),
                'nama_matkul_ind' => $this->validated('nama_matkul_ind', null),
                'singkatan_matkul_ind' => $this->validated('singkatan_matkul_ind', null),
                'nama_matkul_eng' => $this->validated('nama_matkul_eng', null),
                'singkatan_matkul_eng' => $this->validated('singkatan_matkul_eng', null),
                'sks_teori' => $this->validated('sks_teori', null),
                'sks_praktikum' => $this->validated('sks_praktikum', null),
                'sks_praktikum_lapangan' => $this->validated('sks_praktikum_lapangan', null),
                'is_active' => $this->validated('is_active', null),
                'min_bobot' => $this->validated('min_bobot', null),
                'id_matkul_sifat' => $this->validated('id_matkul_sifat', null),
                'id_matkul_kelompok' => $this->validated('id_matkul_kelompok', null),
                'id_kurikulum_jenis' => $this->validated('id_kurikulum_jenis', null),
                'info' => $this->validated('info', null),
                'sks_simulasi' => $this->validated('sks_simulasi', null),
                'min_ipk' => $this->validated('min_ipk', null),
                'jml_pertemuan' => $this->validated('jml_pertemuan', null),
                'semester' => $this->validated('semester', null),
                'ada_sap' => $this->validated('ada_sap', null),
                'ada_silabus' => $this->validated('ada_silabus', null),
                'ada_bahan_ajar' => $this->validated('ada_bahan_ajar', null),
                'ada_acara_praktek' => $this->validated('ada_acara_praktek', null),
                'ada_diktat' => $this->validated('ada_diktat', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'is_change' => $this->validated('is_change', null),
                'id_prodi' => $this->validated('id_prodi', null),
                'is_wajib' => $this->validated('is_wajib', null),
                'is_matkul_praktikum' => $this->validated('is_matkul_praktikum', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}