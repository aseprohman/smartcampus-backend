<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\KRS;

use App\Modules\Akademik\Application\DTO\KRS\UpdateKrsMahasiswaData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateKrsMahasiswaRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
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
        $entityId = (string) $this->route('krsMahasiswaId');

        return [
            'id_prodi' => ['sometimes', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_mahasiswa' => ['sometimes', 'integer', Rule::exists('mahasiswa', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'is_approve' => ['sometimes', 'nullable', 'boolean'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:200'],
            'tgl_approve' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'nullable'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateKrsMahasiswaData
    {
        return new UpdateKrsMahasiswaData(
            attributes: array_filter([
                'id_prodi' => $this->validated('id_prodi', null),
                'id_mahasiswa' => $this->validated('id_mahasiswa', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'is_approve' => $this->validated('is_approve', null),
                'is_mbkm' => $this->validated('is_mbkm', null),
                'keterangan' => $this->validated('keterangan', null),
                'tgl_approve' => $this->validated('tgl_approve', null),
                'status' => $this->validated('status', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}