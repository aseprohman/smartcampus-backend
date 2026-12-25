<?php
// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\CreateJadwalKelasMatkulRealisasiData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreJadwalKelasMatkulRealisasiRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_uts')) {
            $normalizedIsUts = filter_var(
                $this->input('is_uts'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsUts !== null) {
                $this->merge([
                    'is_uts' => $normalizedIsUts,
                ]);
            }
        }

        if ($this->exists('is_uas')) {
            $normalizedIsUas = filter_var(
                $this->input('is_uas'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsUas !== null) {
                $this->merge([
                    'is_uas' => $normalizedIsUas,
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
        return [
            'id_jadwal_kelas_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('jadwal_kelas_matkul', 'id')->whereNull('deleted_at')],
            'id_jadwal_kelas_matkul_planning' => ['sometimes', 'nullable', 'integer'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],
            'sks' => ['sometimes', 'nullable', 'integer'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ruangan', 'id')->whereNull('deleted_at')],
            'jam_start' => ['sometimes', 'nullable'],
            'jam_end' => ['sometimes', 'nullable'],
            'id_dosen_pengawas' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'is_uts' => ['sometimes', 'nullable', 'boolean'],
            'is_uas' => ['sometimes', 'nullable', 'boolean'],
            'is_online' => ['sometimes', 'nullable', 'boolean'],
            'webinar' => ['sometimes', 'nullable', 'string', 'max:200'],
            'id_zoom_meeting' => ['sometimes', 'nullable', 'integer'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateJadwalKelasMatkulRealisasiData
    {
        return new CreateJadwalKelasMatkulRealisasiData(
            attributes: array_filter([
                'id_jadwal_kelas_matkul' => $this->validated('id_jadwal_kelas_matkul', null),
                'id_jadwal_kelas_matkul_planning' => $this->validated('id_jadwal_kelas_matkul_planning', null),
                'tanggal' => $this->validated('tanggal', null),
                'id_matkul' => $this->validated('id_matkul', null),
                'sks' => $this->validated('sks', null),
                'id_ruangan' => $this->validated('id_ruangan', null),
                'jam_start' => $this->validated('jam_start', null),
                'jam_end' => $this->validated('jam_end', null),
                'id_dosen_pengawas' => $this->validated('id_dosen_pengawas', null),
                'is_uts' => $this->validated('is_uts', null),
                'is_uas' => $this->validated('is_uas', null),
                'is_online' => $this->validated('is_online', null),
                'webinar' => $this->validated('webinar', null),
                'id_zoom_meeting' => $this->validated('id_zoom_meeting', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
