<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\UpdateRolePermissionData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rolePermissionId = (string) $this->route('rolePermissionId');

        return [
            'id_iam_roles' => ['required', 'integer', Rule::exists('iam_roles', 'id')->whereNull('deleted_at')],
            'id_iam_permissions' => [
                'required',
                'integer',
                Rule::exists('iam_permissions', 'id')->whereNull('deleted_at'),
                Rule::unique('iam_role_permissions', 'id_iam_permissions')
                    ->ignore($rolePermissionId, 'id')
                    ->where(fn ($query) => $query->where('id_iam_roles', $this->input('id_iam_roles'))),
            ],
        ];
    }

    public function toData(): UpdateRolePermissionData
    {
        return new UpdateRolePermissionData(
            attributes: [
                'id_iam_roles' => $this->validated('id_iam_roles'),
                'id_iam_permissions' => $this->validated('id_iam_permissions'),
            ],
        );
    }
}
