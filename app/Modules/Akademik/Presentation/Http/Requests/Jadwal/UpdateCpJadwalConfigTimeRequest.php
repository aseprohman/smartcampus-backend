<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigTimeData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateCpJadwalConfigTimeRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_unlisted')) {
            $normalizedIsUnlisted = filter_var(
                $this->input('is_unlisted'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsUnlisted !== null) {
                $this->merge([
                    'is_unlisted' => $normalizedIsUnlisted,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('cpJadwalConfigTimeId');

        return [
            'id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_prodi_kelas' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi_kelas', 'id')->whereNull('deleted_at')],
            'id_hari' => ['sometimes', 'nullable', 'integer', Rule::exists('m_hari', 'id')->whereNull('deleted_at')],
            'start_time' => ['sometimes', 'nullable'],
            'end_time' => ['sometimes', 'nullable'],
            'is_unlisted' => ['sometimes', 'nullable', 'boolean'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ruangan', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateCpJadwalConfigTimeData
    {
        return new UpdateCpJadwalConfigTimeData(
            attributes: array_filter([
                'id_prodi' => $this->validated('id_prodi', null),
                'id_prodi_kelas' => $this->validated('id_prodi_kelas', null),
                'id_hari' => $this->validated('id_hari', null),
                'start_time' => $this->validated('start_time', null),
                'end_time' => $this->validated('end_time', null),
                'is_unlisted' => $this->validated('is_unlisted', null),
                'id_ruangan' => $this->validated('id_ruangan', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}