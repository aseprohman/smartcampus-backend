<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateUserPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'permissions' => ['required', 'array'],
            'permissions.*' => ['required', 'array'],
            'permissions.*.permission_id' => ['required', 'integer', Rule::exists('iam_permissions', 'id')->whereNull('deleted_at')],
            'permissions.*.is_allowed' => ['required', 'boolean'],
            'id' => ['prohibited'],
            'created_by' => ['prohibited'],
            'updated_by' => ['prohibited'],
            'deleted_by' => ['prohibited'],
            'created_at' => ['prohibited'],
            'updated_at' => ['prohibited'],
            'deleted_at' => ['prohibited'],
            'password_hash' => ['prohibited'],
            'token_hash' => ['prohibited'],
            'client_secret_hash' => ['prohibited'],
            'client_secret_encrypted' => ['prohibited'],
            'is_system' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $permissionIds = [];

            foreach ((array) $this->input('permissions', []) as $index => $permission) {
                if (! is_array($permission)) {
                    continue;
                }

                $permissionId = trim((string) ($permission['permission_id'] ?? ''));

                if ($permissionId === '') {
                    continue;
                }

                if (in_array($permissionId, $permissionIds, true)) {
                    $validator->errors()->add("permissions.$index.permission_id", 'Duplicate permission_id is not allowed.');
                    continue;
                }

                $permissionIds[] = $permissionId;
            }
        });
    }

    /**
     * @return array<int, array{permission_id: string, is_allowed: bool}>
     */
    public function permissionPayload(): array
    {
        $permissions = [];

        foreach ((array) $this->validated('permissions', []) as $permission) {
            if (! is_array($permission)) {
                continue;
            }

            $permissions[] = [
                'permission_id' => trim((string) $permission['permission_id']),
                'is_allowed' => (bool) $permission['is_allowed'],
            ];
        }

        return $permissions;
    }
}
