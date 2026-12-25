<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitaData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMahasiswaAktivitaRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_flagship')) {
            $normalizedIsFlagship = filter_var(
                $this->input('is_flagship'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsFlagship !== null) {
                $this->merge([
                    'is_flagship' => $normalizedIsFlagship,
                ]);
            }
        }

        if ($this->exists('is_kelompok')) {
            $normalizedIsKelompok = filter_var(
                $this->input('is_kelompok'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsKelompok !== null) {
                $this->merge([
                    'is_kelompok' => $normalizedIsKelompok,
                ]);
            }
        }

        if ($this->exists('is_approved')) {
            $normalizedIsApproved = filter_var(
                $this->input('is_approved'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsApproved !== null) {
                $this->merge([
                    'is_approved' => $normalizedIsApproved,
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
        $entityId = (string) $this->route('mahasiswaAktivitaId');

        return [
            'is_flagship' => ['sometimes', 'nullable', 'boolean'],
            'is_kelompok' => ['sometimes', 'nullable', 'boolean'],
            'id_jenis_aktivitas' => ['sometimes', 'nullable', 'integer', Rule::exists('m_jenis_aktivitas', 'id')->whereNull('deleted_at')],
            'id_prodi' => ['sometimes', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_tahun_akademik' => ['sometimes', 'integer', Rule::exists('m_tahun_akademik', 'id')->whereNull('deleted_at')],
            'judul' => ['sometimes', 'string', 'max:700'],
            'keterangan' => ['sometimes', 'nullable', 'string', 'max:300'],
            'lokasi' => ['sometimes', 'nullable', 'string', 'max:300'],
            'sk_tugas' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tanggal_sk_tugas' => ['sometimes', 'nullable', 'date'],
            'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'tanggal_selesai' => ['sometimes', 'nullable', 'date'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('mahasiswa_aktivitas', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'is_approved' => ['sometimes', 'nullable', 'boolean'],
            'datas' => ['sometimes', 'nullable', 'array'],
            'is_mbkm' => ['sometimes', 'nullable', 'boolean'],
            'jenis_anggota' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaAktivitaData
    {
        return new UpdateMahasiswaAktivitaData(
            attributes: array_filter([
                'is_flagship' => $this->validated('is_flagship', null),
                'is_kelompok' => $this->validated('is_kelompok', null),
                'id_jenis_aktivitas' => $this->validated('id_jenis_aktivitas', null),
                'id_prodi' => $this->validated('id_prodi', null),
                'id_tahun_akademik' => $this->validated('id_tahun_akademik', null),
                'judul' => $this->validated('judul', null),
                'keterangan' => $this->validated('keterangan', null),
                'lokasi' => $this->validated('lokasi', null),
                'sk_tugas' => $this->validated('sk_tugas', null),
                'tanggal_sk_tugas' => $this->validated('tanggal_sk_tugas', null),
                'tanggal_mulai' => $this->validated('tanggal_mulai', null),
                'tanggal_selesai' => $this->validated('tanggal_selesai', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'is_approved' => $this->validated('is_approved', null),
                'datas' => $this->validated('datas', null),
                'is_mbkm' => $this->validated('is_mbkm', null),
                'jenis_anggota' => $this->validated('jenis_anggota', null),
                'is_upload' => $this->validated('is_upload', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
