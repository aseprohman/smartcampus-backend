<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Penilaian;

use App\Modules\Akademik\Application\DTO\Penilaian\UpdateStudiTranskripNilaiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateStudiTranskripNilaiRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_lulus')) {
            $normalizedIsLulus = filter_var(
                $this->input('is_lulus'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsLulus !== null) {
                $this->merge([
                    'is_lulus' => $normalizedIsLulus,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('studiTranskripNilaiId');

        return [
            'id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'bobot' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:3'],
            'is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'semester' => ['sometimes', 'nullable', 'integer'],
            'nilai' => ['sometimes', 'nullable', 'integer'],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_konversi_aktivitas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_nilai_transfer' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer'],
            'id_mahasiswa' => ['sometimes', 'nullable', 'integer'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateStudiTranskripNilaiData
    {
        return new UpdateStudiTranskripNilaiData(
            attributes: array_filter([
                'id_matkul' => $this->validated('id_matkul', null),
                'bobot' => $this->validated('bobot', null),
                'grade' => $this->validated('grade', null),
                'is_lulus' => $this->validated('is_lulus', null),
                'semester' => $this->validated('semester', null),
                'nilai' => $this->validated('nilai', null),
                'sks' => $this->validated('sks', null),
                'id_konversi_aktivitas' => $this->validated('id_konversi_aktivitas', null),
                'id_nilai_transfer' => $this->validated('id_nilai_transfer', null),
                'id_jadwal_kelas_matkul' => $this->validated('id_jadwal_kelas_matkul', null),
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}