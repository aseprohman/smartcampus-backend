<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class JadwalKelasWidgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_tahun_akademik' => [
                'required',
                'integer',
                Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at'),
            ],
            'id_prodi' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('m_prodi', 'id')->whereNull('deleted_at'),
            ],
            'id_prodi_kelas' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('m_prodi_kelas', 'id')->whereNull('deleted_at'),
            ],
            'id_hari' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('m_hari', 'id'),
            ],
            'id_matkul' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('m_matkul', 'id')->whereNull('deleted_at'),
            ],
            'kelas' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],
            'id_dosen' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('dosen_staff', 'id')->whereNull('deleted_at'),
            ],
            'is_online' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::in([0, 1]),
            ],
        ];
    }

    /**
     * @return array{id_tahun_akademik:int,id_prodi:int|null,id_prodi_kelas:int|null,id_hari:int|null,id_matkul:int|null,kelas:string|null,id_dosen:int|null,is_online:int|null}
     */
    public function toFilters(): array
    {
        $validated = $this->validated();

        return [
            'id_tahun_akademik' => (int) $this->validated('id_tahun_akademik'),
            'id_prodi' => $this->filled('id_prodi') ? (int) $this->validated('id_prodi') : null,
            'id_prodi_kelas' => $this->filled('id_prodi_kelas') ? (int) $this->validated('id_prodi_kelas') : null,
            'id_hari' => $this->filled('id_hari') ? (int) $this->validated('id_hari') : null,
            'id_matkul' => $this->filled('id_matkul') ? (int) $this->validated('id_matkul') : null,
            'kelas' => $this->filled('kelas') ? trim((string) $this->validated('kelas')) : null,
            'id_dosen' => $this->filled('id_dosen') ? (int) $this->validated('id_dosen') : null,
            'is_online' => array_key_exists('is_online', $validated) && $validated['is_online'] !== null
                ? (int) $validated['is_online']
                : null,
        ];
    }
}
