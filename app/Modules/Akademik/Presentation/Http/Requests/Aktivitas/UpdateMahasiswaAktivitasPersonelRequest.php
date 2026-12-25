<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasPersonelData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMahasiswaAktivitasPersonelRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_upload')) {
            $normalizedIsUpload = filter_var(
                $this->input('is_upload'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsUpload !== null) {
                $this->merge([
                    'is_upload' => $normalizedIsUpload,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaAktivitasPersonelId');

        return [
            'id_mahasiswa' => ['sometimes', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
            'jenis_peran' => ['sometimes', 'nullable', 'integer'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],
            'nama_jenis_peran' => ['sometimes', 'nullable', 'string', 'max:30'],
            'id_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaAktivitasPersonelData
    {
        return new UpdateMahasiswaAktivitasPersonelData(
            attributes: array_filter([
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
                'jenis_peran' => $this->validated('jenis_peran', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'nama_jenis_peran' => $this->validated('nama_jenis_peran', null),
                'id_anggota' => $this->validated('id_anggota', null),
                'is_upload' => $this->validated('is_upload', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
