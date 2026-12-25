<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigAvailabilityData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateCpJadwalConfigAvailabilityRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_available')) {
            $normalizedIsAvailable = filter_var(
                $this->input('is_available'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsAvailable !== null) {
                $this->merge([
                    'is_available' => $normalizedIsAvailable,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('cpJadwalConfigAvailabilityId');

        return [
            'id_dosen' => ['sometimes', 'nullable', 'integer', Rule::exists('dosen_staff', 'id')->whereNull('deleted_at')],
            'id_hari' => ['sometimes', 'nullable', 'integer', Rule::exists('m_hari', 'id')->whereNull('deleted_at')],
            'start_time' => ['sometimes', 'nullable'],
            'end_time' => ['sometimes', 'nullable'],
            'is_available' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateCpJadwalConfigAvailabilityData
    {
        return new UpdateCpJadwalConfigAvailabilityData(
            attributes: array_filter([
                'id_dosen' => $this->validated('id_dosen', null),
                'id_hari' => $this->validated('id_hari', null),
                'start_time' => $this->validated('start_time', null),
                'end_time' => $this->validated('end_time', null),
                'is_available' => $this->validated('is_available', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}