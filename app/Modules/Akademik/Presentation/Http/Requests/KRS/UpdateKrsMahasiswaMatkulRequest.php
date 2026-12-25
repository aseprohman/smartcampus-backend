<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Application\DTO\KRS\UpdateKrsMahasiswaMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateKrsMahasiswaMatkulRequest extends FormRequest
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

        if ($this->exists('is_approve')) {
            $normalizedIsApprove = filter_var(
                $this->input('is_approve'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsApprove !== null) {
                $this->merge([
                    'is_approve' => $normalizedIsApprove,
                ]);
            }
        }

        if ($this->exists('is_mbkm')) {
            $normalizedIsMbkm = filter_var(
                $this->input('is_mbkm'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsMbkm !== null) {
                $this->merge([
                    'is_mbkm' => $normalizedIsMbkm,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('krsMahasiswaMatkulId');

        return [
            'id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'sks' => ['sometimes', 'integer'],
            'id_jadwal_kelas_matkul' => ['sometimes', 'integer', Rule::exists('jadwal_kelas_matkul', 'id')->whereNull('deleted_at')],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],
            'is_approve' => ['sometimes', 'nullable', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'status' => ['sometimes', 'nullable', 'string', 'max:30'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateKrsMahasiswaMatkulData
    {
        return new UpdateKrsMahasiswaMatkulData(
            attributes: array_filter([
                'id_matkul' => $this->validated('id_matkul', null),
                'sks' => $this->validated('sks', null),
                'id_jadwal_kelas_matkul' => $this->validated('id_jadwal_kelas_matkul', null),
                'is_upload' => $this->validated('is_upload', null),
                'is_approve' => $this->validated('is_approve', null),
                'notes' => $this->validated('notes', null),
                'is_mbkm' => $this->validated('is_mbkm', null),
                'status' => $this->validated('status', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}