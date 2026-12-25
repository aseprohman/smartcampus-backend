<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\UpdateJadwalKelasMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateJadwalKelasMatkulRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_final')) {
            $normalizedIsFinal = filter_var(
                $this->input('is_final'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsFinal !== null) {
                $this->merge([
                    'is_final' => $normalizedIsFinal,
                ]);
            }
        }

        if ($this->exists('is_dateplan')) {
            $normalizedIsDateplan = filter_var(
                $this->input('is_dateplan'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsDateplan !== null) {
                $this->merge([
                    'is_dateplan' => $normalizedIsDateplan,
                ]);
            }
        }

        if ($this->exists('is_validasi')) {
            $normalizedIsValidasi = filter_var(
                $this->input('is_validasi'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsValidasi !== null) {
                $this->merge([
                    'is_validasi' => $normalizedIsValidasi,
                ]);
            }
        }

        if ($this->exists('is_online')) {
            $normalizedIsOnline = filter_var(
                $this->input('is_online'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsOnline !== null) {
                $this->merge([
                    'is_online' => $normalizedIsOnline,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('jadwalKelasMatkulId');

        return [
            'id_program_kuliah' => ['sometimes', 'nullable', 'integer', Rule::exists('program_kuliah', 'id')->whereNull('deleted_at')],
            'id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi_kelas', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'nullable', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'kelas' => ['sometimes', 'nullable', 'string', 'max:20'],
            'id_hari' => ['sometimes', 'nullable', 'integer', Rule::exists('m_hari', 'id')->whereNull('deleted_at')],
            'id_ruangan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ruangan', 'id')->whereNull('deleted_at')],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'jam_start' => ['sometimes', 'nullable'],
            'jam_end' => ['sometimes', 'nullable'],
            'tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'jml_pertemuan' => ['sometimes', 'nullable', 'integer'],
            'jml_pengajar' => ['sometimes', 'nullable', 'integer'],
            'codegen' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_final' => ['sometimes', 'nullable', 'boolean'],
            'is_dateplan' => ['sometimes', 'nullable', 'boolean'],
            'css_class' => ['sometimes', 'nullable', 'string', 'max:50'],
            'id_dosen' => ['sometimes', 'array'],
            'id_dosen.*' => ['required', 'integer', 'distinct', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('jadwal_kelas_matkul', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'is_validasi' => ['sometimes', 'nullable', 'boolean'],
            'is_online' => ['sometimes', 'nullable', 'boolean'],
            'tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'tgl_tutup' => ['sometimes', 'nullable', 'date'],
            'kapasitas' => ['sometimes', 'nullable', 'integer'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateJadwalKelasMatkulData
    {
        return new UpdateJadwalKelasMatkulData(
            attributes: array_filter([
                'id_program_kuliah' => $this->validated('id_program_kuliah', null),
                'id_prodi' => $this->validated('id_prodi', null),
                'id_prodi_kelas' => $this->validated('id_prodi_kelas', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'id_matkul' => $this->validated('id_matkul', null),
                'kelas' => $this->validated('kelas', null),
                'id_hari' => $this->validated('id_hari', null),
                'id_ruangan' => $this->validated('id_ruangan', null),
                'sks' => $this->validated('sks', null),
                'jam_start' => $this->validated('jam_start', null),
                'jam_end' => $this->validated('jam_end', null),
                'tgl_mulai' => $this->validated('tgl_mulai', null),
                'jml_pertemuan' => $this->validated('jml_pertemuan', null),
                'jml_pengajar' => $this->validated('jml_pengajar', null),
                'codegen' => $this->validated('codegen', null),
                'is_final' => $this->validated('is_final', null),
                'is_dateplan' => $this->validated('is_dateplan', null),
                'css_class' => $this->validated('css_class', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'is_validasi' => $this->validated('is_validasi', null),
                'is_online' => $this->validated('is_online', null),
                'tgl_akhir' => $this->validated('tgl_akhir', null),
                'tgl_tutup' => $this->validated('tgl_tutup', null),
                'kapasitas' => $this->validated('kapasitas', null),
            ], static fn (mixed $value): bool => $value !== null),
            dosenIds: $this->exists('id_dosen')
                ? array_map(
                    static fn (mixed $id): int => (int) $id,
                    (array) $this->validated('id_dosen', []),
                )
                : null,
        );
    }
}
