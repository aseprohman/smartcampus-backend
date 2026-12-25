<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\UpdateMahasiswaKonversiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMahasiswaKonversiRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_valid')) {
            $normalizedIsValid = filter_var(
                $this->input('is_valid'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsValid !== null) {
                $this->merge([
                    'is_valid' => $normalizedIsValid,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaKonversiId');

        return [
            'id_mahasiswa' => ['sometimes', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
            'is_valid' => ['sometimes', 'nullable', 'boolean'],
            'id_pt_asal' => ['sometimes', 'nullable', 'integer', Rule::exists('m_perguruan_tinggi', 'id')],
            'id_prodi_all' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi_all', 'id')],
            'datas' => ['sometimes', 'nullable', 'array'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:400'],
            'id_mahasiswa_aktivitas' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa_aktivitas', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaKonversiData
    {
        return new UpdateMahasiswaKonversiData(
            attributes: array_filter([
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
                'is_valid' => $this->validated('is_valid', null),
                'id_pt_asal' => $this->validated('id_pt_asal', null),
                'id_prodi_all' => $this->validated('id_prodi_all', null),
                'datas' => $this->validated('datas', null),
                'notes' => $this->validated('notes', null),
                'id_mahasiswa_aktivitas' => $this->validated('id_mahasiswa_aktivitas', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}