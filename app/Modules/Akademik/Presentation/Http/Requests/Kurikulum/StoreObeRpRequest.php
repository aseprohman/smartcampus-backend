<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeRpData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreObeRpRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // No string normalization rules inferred from schema.

    }

    public function rules(): array
    {
        return [
            'id_kurikulum_matkul' => ['required', 'integer', Rule::exists('m_kurikulum_matkul', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'id_dosen_staff_penyusun' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'kode_dokumen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'versi' => ['sometimes', 'nullable', 'string', 'max:20'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:500'],
            'pustaka' => ['sometimes', 'nullable', 'array'],
            'status' => ['sometimes', 'string', 'max:30'],
            'id_dosen_staff_approved_by' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'approved_at' => ['sometimes', 'nullable', 'date'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateObeRpData
    {
        return new CreateObeRpData(
            attributes: array_filter([
                'id_kurikulum_matkul' => $this->validated('id_kurikulum_matkul', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'id_dosen_staff_penyusun' => $this->validated('id_dosen_staff_penyusun', null),
                'kode_dokumen' => $this->validated('kode_dokumen', null),
                'versi' => $this->validated('versi', null),
                'deskripsi' => $this->validated('deskripsi', null),
                'pustaka' => $this->validated('pustaka', null),
                'status' => $this->validated('status', null),
                'id_dosen_staff_approved_by' => $this->validated('id_dosen_staff_approved_by', null),
                'approved_at' => $this->validated('approved_at', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}