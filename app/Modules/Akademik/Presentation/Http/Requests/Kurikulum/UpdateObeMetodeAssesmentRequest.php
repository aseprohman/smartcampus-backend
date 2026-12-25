<?php

namespace App\Modules\Akademik\Presentation\Http\Requests\Kurikulum;

use App\Modules\Akademik\Application\DTO\Kurikulum\UpdateObeMetodeAssesmentData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


final class UpdateObeMetodeAssesmentRequest extends FormRequest
{
    private const PROHIBITED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('is_lock')) {
            $normalizedIsLock = filter_var(
                $this->input('is_lock'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE,
            );

            if ($normalizedIsLock !== null) {
                $this->merge([
                    'is_lock' => $normalizedIsLock,
                ]);
            }
        }

    }

    public function rules(): array
    {
        $entityId = (string) $this->route('obeMetodeAssesmentId');

        return [
            'metode' => ['sometimes', 'string', 'max:50'],
            'deskripsi' => ['sometimes', 'nullable', 'string', 'max:300'],
            'is_lock' => ['sometimes', 'nullable', 'boolean'],

            // 'id' => ['prohibited'],
            // 'created_at' => ['prohibited'],
            // 'updated_at' => ['prohibited'],
            // 'deleted_at' => ['prohibited'],
        ];
    }

    public function toData(): UpdateObeMetodeAssesmentData
    {
        return new UpdateObeMetodeAssesmentData(
            attributes: array_filter([
                'metode' => $this->validated('metode', null),
                'deskripsi' => $this->validated('deskripsi', null),
                'is_lock' => $this->validated('is_lock', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}