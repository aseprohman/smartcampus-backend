<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigRoomMatkulData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateCpJadwalConfigRoomMatkulRequest extends FormRequest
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
        $entityId = (string) $this->route('cpJadwalConfigRoomMatkulId');

        return [
            'start_time' => ['sometimes', 'nullable'],
            'end_time' => ['sometimes', 'nullable'],
            'id_ruangan' => ['sometimes', 'nullable', 'integer', Rule::exists('m_ruangan', 'id')->whereNull('deleted_at')],
            'id_matkul' => ['sometimes', 'nullable', 'integer', Rule::exists('m_matkul', 'id')->whereNull('deleted_at')],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateCpJadwalConfigRoomMatkulData
    {
        return new UpdateCpJadwalConfigRoomMatkulData(
            attributes: array_filter([
                'start_time' => $this->validated('start_time', null),
                'end_time' => $this->validated('end_time', null),
                'id_ruangan' => $this->validated('id_ruangan', null),
                'id_matkul' => $this->validated('id_matkul', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}