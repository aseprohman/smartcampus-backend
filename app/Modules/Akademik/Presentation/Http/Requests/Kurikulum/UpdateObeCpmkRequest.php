<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeCpmkData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeCpmkRequest extends FormRequest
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
        $entityId = (string) $this->route('obeCpmkId');

        return [
            'id_kurikulum_matkul' => ['sometimes', 'integer', Rule::exists('m_kurikulum_matkul', 'id')->whereNull('deleted_at')],
            'kode' => ['sometimes', 'string', 'max:30'],
            'deskripsi' => ['sometimes', 'string', 'max:500'],
            'indikator' => ['sometimes', 'nullable', 'string', 'max:500'],
            'bobot_cpl' => ['sometimes', 'nullable', 'numeric'],
            'urutan' => ['sometimes', 'nullable', 'integer'],
            'is_active' => ['sometimes', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeCpmkData
    {
        $attributes = array_filter([
            'id_kurikulum_matkul' => $this->validated('id_kurikulum_matkul', null),
            'kode' => $this->validated('kode', null),
            'deskripsi' => $this->validated('deskripsi', null),
            'bobot_cpl' => $this->validated('bobot_cpl', null),
            'urutan' => $this->validated('urutan', null),
            'is_active' => $this->validated('is_active', null),
        ], static fn (mixed $value): bool => $value !== null);

        if ($this->exists('indikator')) {
            $attributes['indikator'] = $this->validated('indikator');
        }

        return new UpdateObeCpmkData(
            attributes: $attributes,
        );
    }
}
