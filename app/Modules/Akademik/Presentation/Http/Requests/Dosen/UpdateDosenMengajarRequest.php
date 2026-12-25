<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Dosen;

use App\Modules\Akademik\Application\DTO\Dosen\UpdateDosenMengajarData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateDosenMengajarRequest extends FormRequest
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
        $entityId = (string) $this->route('dosenMengajarId');

        return [
            'id_dosen' => ['sometimes', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'id_matkul' => ['sometimes', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'id_jadwal_kelas_matkul' => ['sometimes', 'integer'],
            'nama_kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'rencana_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'realisasi_pertemuan' => ['sometimes', 'nullable', 'integer'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateDosenMengajarData
    {
        return new UpdateDosenMengajarData(
            attributes: array_filter([
                'id_dosen' => $this->validated('id_dosen', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'id_matkul' => $this->validated('id_matkul', null),
                'id_jadwal_kelas_matkul' => $this->validated('id_jadwal_kelas_matkul', null),
                'nama_kelas' => $this->validated('nama_kelas', null),
                'rencana_pertemuan' => $this->validated('rencana_pertemuan', null),
                'realisasi_pertemuan' => $this->validated('realisasi_pertemuan', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}