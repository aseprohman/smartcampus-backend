<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenPenugasanData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateDosenPenugasanRequest extends FormRequest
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
        $entityId = (string) $this->route('dosenPenugasanId');

        return [
            'id_dosen' => ['sometimes', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'nomor' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'tahun' => ['sometimes', 'integer'],
            'tgl_create' => ['sometimes', 'nullable', 'date'],
            'tgl_ptk_keluar' => ['sometimes', 'nullable', 'date'],
            'id_stat_pegawai' => ['sometimes', 'nullable', 'integer'],
            'id_jns_keluar' => ['sometimes', 'nullable', 'integer'],
            'id_ikatan_kerja' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ikatan_kerja', 'id')->whereNull('deleted_at')],
            'id_registrasi_dosen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_prodi' => ['sometimes', 'nullable', 'string', 'max:50'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateDosenPenugasanData
    {
        return new UpdateDosenPenugasanData(
            attributes: array_filter([
                'id_dosen' => $this->validated('id_dosen', null),
                'nomor' => $this->validated('nomor', null),
                'tanggal' => $this->validated('tanggal', null),
                'tanggal_mulai' => $this->validated('tanggal_mulai', null),
                'tahun' => $this->validated('tahun', null),
                'tgl_create' => $this->validated('tgl_create', null),
                'tgl_ptk_keluar' => $this->validated('tgl_ptk_keluar', null),
                'id_stat_pegawai' => $this->validated('id_stat_pegawai', null),
                'id_jns_keluar' => $this->validated('id_jns_keluar', null),
                'id_ikatan_kerja' => $this->validated('id_ikatan_kerja', null),
                'id_registrasi_dosen' => $this->validated('id_registrasi_dosen', null),
                'id_prodi' => $this->validated('id_prodi', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}