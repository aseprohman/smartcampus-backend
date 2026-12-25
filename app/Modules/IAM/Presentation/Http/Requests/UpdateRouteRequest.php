<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateRouteData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class UpdateRouteRequest extends FormRequest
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
        $entityId = (string) $this->route('routeId');

        return [
            'method' => ['sometimes', 'string', 'max:16'],
            'uri_pattern' => ['sometimes', 'string', 'max:255'],
            'permission_code' => ['sometimes', 'string', 'max:96'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    public function toData(): UpdateRouteData
    {
        return new UpdateRouteData(
            attributes: $this->validated(),
        );
    }
}