<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\CreateRolePermissionData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_iam_roles' => ['required', 'integer', Rule::exists('iam_roles', 'id')->whereNull('deleted_at')],
            'id_iam_permissions' => [
                'required',
                'integer',
                Rule::exists('iam_permissions', 'id')->whereNull('deleted_at'),
                Rule::unique('iam_role_permissions', 'id_iam_permissions')
                    ->where(fn ($query) => $query->where('id_iam_roles', $this->input('id_iam_roles'))),
            ],
        ];
    }

    public function toData(): CreateRolePermissionData
    {
        return new CreateRolePermissionData(
            attributes: array_filter([
                'id_iam_roles' => $this->validated('id_iam_roles', null),
                'id_iam_permissions' => $this->validated('id_iam_permissions', null),
            ], static fn (mixed $value): bool => $value !== null),
        );
    }
}
