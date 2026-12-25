<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\CreateRoutesPermissionData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreRoutesPermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
    }

    public function rules(): array
    {
        return [
            'id_iam_routes' => ['required', 'integer', Rule::exists('iam_routes', 'id')],
            'id_iam_permissions' => ['required', 'integer', Rule::exists('iam_permissions', 'id')->whereNull('deleted_at')],
        ];
    }

    public function toData(): CreateRoutesPermissionData
    {
        return new CreateRoutesPermissionData(
            attributes: array_filter([
                'id_iam_routes' => $this->validated('id_iam_routes', null),
                'id_iam_permissions' => $this->validated('id_iam_permissions', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
