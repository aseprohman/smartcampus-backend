<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\UpdateMTahunAkademikData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateMTahunAkademikRequest extends FormRequest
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
        $entityId = (string) $this->route('mTahunAkademikId');

        return [
            'tahun_1' => ['sometimes', 'integer'],
            'tahun_2' => ['sometimes', 'integer'],
            'jenis' => ['sometimes'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_tahun_akademik', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMTahunAkademikData
    {
        return new UpdateMTahunAkademikData(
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