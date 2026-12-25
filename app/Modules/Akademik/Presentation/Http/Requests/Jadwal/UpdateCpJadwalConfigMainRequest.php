<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Jadwal;

use App\Modules\Akademik\Application\DTO\Jadwal\UpdateCpJadwalConfigMainData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateCpJadwalConfigMainRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('value_bool')) {
            $normalizedValueBool = filter_var(
                $this->input('value_bool'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedValueBool !== null) {
                $this->merge([
                    'value_bool' => $normalizedValueBool,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('cpJadwalConfigMainId');

        return [
            'key_config' => ['sometimes', 'nullable', 'string', 'max:50'],
            'value_char' => ['sometimes', 'nullable', 'string', 'max:50'],
            'value_int' => ['sometimes', 'nullable', 'integer'],
            'value_bool' => ['sometimes', 'nullable', 'boolean'],
            'value_jam' => ['sometimes', 'nullable'],
            'value_date' => ['sometimes', 'nullable', 'date'],
            'label' => ['sometimes', 'nullable', 'string', 'max:100'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateCpJadwalConfigMainData
    {
        return new UpdateCpJadwalConfigMainData(
            attributes: array_filter([
                'key_config' => $this->validated('key_config', null),
                'value_char' => $this->validated('value_char', null),
                'value_int' => $this->validated('value_int', null),
                'value_bool' => $this->validated('value_bool', null),
                'value_jam' => $this->validated('value_jam', null),
                'value_date' => $this->validated('value_date', null),
                'label' => $this->validated('label', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}