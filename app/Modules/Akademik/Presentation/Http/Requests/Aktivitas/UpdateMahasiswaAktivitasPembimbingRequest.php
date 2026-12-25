<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasPembimbingData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMahasiswaAktivitasPembimbingRequest extends FormRequest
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
        return [
            'id_pembimbing' => ['sometimes', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'pembimbing_ke' => ['sometimes', 'integer', 'min:1'],
            'id_kategori_kegiatan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenis_aktivitas', 'id')->whereNull('deleted_at')],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50'],

            'id' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaAktivitasPembimbingData
    {
        return new UpdateMahasiswaAktivitasPembimbingData(
            attributes: array_filter([
                'id_pembimbing' => $this->validated('id_pembimbing', null),
                'pembimbing_ke' => $this->validated('pembimbing_ke', null),
                'id_kategori_kegiatan' => $this->validated('id_kategori_kegiatan', null),
                'is_upload' => $this->validated('is_upload', null),
                'id_feeder' => $this->validated('id_feeder', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
