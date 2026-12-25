<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Master;

use App\Modules\Akademik\Application\DTO\Master\UpdateMNilaiBobotData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMNilaiBobotRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_lulus')) {
            $normalizedIsLulus = filter_var(
                $this->input('is_lulus'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsLulus !== null) {
                $this->merge([
                    'is_lulus' => $normalizedIsLulus,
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
        $entityId = (string) $this->route('mNilaiBobotId');

        return [
            'nilai_min' => ['sometimes', 'nullable', 'numeric'],
            'nilai_max' => ['sometimes', 'nullable', 'numeric'],
            'bobot' => ['sometimes', 'nullable', 'numeric'],
            'grade' => ['sometimes', 'nullable', 'string', 'max:5'],
            'predikat_ind' => ['sometimes', 'nullable', 'string', 'max:30'],
            'predikat_eng' => ['sometimes', 'nullable', 'string', 'max:30'],
            'is_lulus' => ['sometimes', 'nullable', 'boolean'],
            'tgl_mulai' => ['sometimes', 'nullable', 'date'],
            'tgl_akhir' => ['sometimes', 'nullable', 'date'],
            'id_prodi' => ['sometimes', 'nullable', 'integer', Rule::exists('m_prodi', 'id')->whereNull('deleted_at')],
            'id_feeder' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('m_nilai_bobot', 'id_feeder')->ignore($entityId, 'id')->whereNull('deleted_at')],
            'is_upload' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateMNilaiBobotData
    {
        return new UpdateMNilaiBobotData(
            attributes: array_filter([
                'nilai_min' => $this->validated('nilai_min', null),
                'nilai_max' => $this->validated('nilai_max', null),
                'bobot' => $this->validated('bobot', null),
                'grade' => $this->validated('grade', null),
                'predikat_ind' => $this->validated('predikat_ind', null),
                'predikat_eng' => $this->validated('predikat_eng', null),
                'is_lulus' => $this->validated('is_lulus', null),
                'tgl_mulai' => $this->validated('tgl_mulai', null),
                'tgl_akhir' => $this->validated('tgl_akhir', null),
                'id_prodi' => $this->validated('id_prodi', null),
                'id_feeder' => $this->validated('id_feeder', null),
                'is_upload' => $this->validated('is_upload', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
