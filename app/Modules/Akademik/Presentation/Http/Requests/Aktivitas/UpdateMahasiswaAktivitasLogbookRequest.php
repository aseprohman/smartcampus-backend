<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Aktivitas;

use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasLogbookData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMahasiswaAktivitasLogbookRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_harian')) {
            $normalizedIsHarian = filter_var(
                $this->input('is_harian'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsHarian !== null) {
                $this->merge([
                    'is_harian' => $normalizedIsHarian,
                ]);
            }
        }

        if ($this->exists('is_hadir')) {
            $normalizedIsHadir = filter_var(
                $this->input('is_hadir'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsHadir !== null) {
                $this->merge([
                    'is_hadir' => $normalizedIsHadir,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('mahasiswaAktivitasLogbookId');

        return [
            'id_mahasiswa_aktivitas_personel' => ['sometimes', 'nullable', 'integer', Rule::exists('mahasiswa_aktivitas_personel', 'id')->whereNull('deleted_at')],
            'is_harian' => ['sometimes', 'nullable', 'boolean'],
            'tanggal' => ['sometimes', 'nullable', 'date'],
            'sampai' => ['sometimes', 'nullable', 'date'],
            'uraian_aktivitas' => ['sometimes', 'nullable', 'string', 'max:300'],
            'kendala' => ['sometimes', 'nullable', 'string', 'max:300'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:300'],
            'is_hadir' => ['sometimes', 'nullable', 'boolean'],
            'alasan_absen' => ['sometimes', 'nullable', 'string', 'max:200'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMahasiswaAktivitasLogbookData
    {
        return new UpdateMahasiswaAktivitasLogbookData(
            attributes: array_filter([
                'id_mahasiswa_aktivitas_personel' => $this->validated('id_mahasiswa_aktivitas_personel', null),
                'is_harian' => $this->validated('is_harian', null),
                'tanggal' => $this->validated('tanggal', null),
                'sampai' => $this->validated('sampai', null),
                'uraian_aktivitas' => $this->validated('uraian_aktivitas', null),
                'kendala' => $this->validated('kendala', null),
                'notes' => $this->validated('notes', null),
                'is_hadir' => $this->validated('is_hadir', null),
                'alasan_absen' => $this->validated('alasan_absen', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
