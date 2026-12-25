<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateIamRouteData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateIamRouteRequest extends FormRequest
{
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
        $entityId = (string) $this->route('iamRouteId');

        return [
            'method' => ['sometimes', 'string', 'max:16'],
            'uri_pattern' => ['sometimes', 'string', 'max:255'],
            'permission_code' => ['sometimes', 'string', 'max:96'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function toData(): UpdateIamRouteData
    {
        return new UpdateIamRouteData(
            attributes: $this->validated(),
        );
    }
}