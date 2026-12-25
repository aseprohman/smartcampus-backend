<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\CreateMTahunAkademikData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class StoreMTahunAkademikRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_active')) {
            $normalizedIsActive = filter_var(
                $this->input('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsActive !== null) {
                $this->merge([
                    'is_active' => $normalizedIsActive,
                ]);
            }
        }

    }

    public function rules(): array
    {
        return [
            'tahun_1' => ['required', 'integer'],
            'tahun_2' => ['required', 'integer'],
            'jenis' => ['required'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_tahun_akademik', 'id_feeder')->whereNull('deleted_at')],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): CreateMTahunAkademikData
    {
        return new CreateMTahunAkademikData(
            attributes: array_filter([
                'tahun_1' => $this->validated('tahun_1', null),
                'tahun_2' => $this->validated('tahun_2', null),
                'jenis' => $this->validated('jenis', null),
                'is_active' => $this->validated('is_active', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'start_date' => $this->validated('start_date', null),
                'end_date' => $this->validated('end_date', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}