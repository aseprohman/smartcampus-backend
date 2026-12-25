<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\BulkUpsertRolePermissionItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class BulkUpsertRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_iam_roles' => ['sometimes', 'nullable', 'integer', Rule::exists('iam_roles', 'id')->whereNull('deleted_at')],
            'id_iam_permissions' => ['sometimes', 'array', 'min:1'],
            'id_iam_permissions.*' => ['integer', 'distinct', Rule::exists('iam_permissions', 'id')->whereNull('deleted_at')],
            'rows' => ['sometimes', 'array', 'min:1'],
            'rows.*.id_iam_roles' => ['required_with:rows', 'integer', Rule::exists('iam_roles', 'id')->whereNull('deleted_at')],
            'rows.*.id_iam_permissions' => ['required_with:rows', 'integer', Rule::exists('iam_permissions', 'id')->whereNull('deleted_at')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rows = $this->input('rows', []);
            $permissionIds = $this->input('id_iam_permissions', []);
            $roleId = $this->input('id_iam_roles');

            $hasRows = is_array($rows) && $rows !== [];
            $hasTopLevelPayload = $roleId !== null && is_array($permissionIds) && $permissionIds !== [];

            if (! $hasRows && ! $hasTopLevelPayload) {
                $validator->errors()->add('rows', 'Payload rows or id_iam_roles with id_iam_permissions is required.');
            }
        });
    }

    /**
     * @return array<int, BulkUpsertRolePermissionItemData>
     */
    public function toData(): array
    {
        $items = [];

        $roleId = $this->validated('id_iam_roles', null);
        $permissionIds = (array) $this->validated('id_iam_permissions', []);

        if ($roleId !== null && $permissionIds !== []) {
            foreach ($permissionIds as $permissionId) {
                $items[] = new BulkUpsertRolePermissionItemData(
                    attributes: [
                        'id_iam_roles' => $roleId,
                        'id_iam_permissions' => $permissionId,
                    ],
                );
            }
        }

        foreach ((array) $this->validated('rows', []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $items[] = new BulkUpsertRolePermissionItemData(
                attributes: array_filter([
                    'id_iam_roles' => $row['id_iam_roles'] ?? null,
                    'id_iam_permissions' => $row['id_iam_permissions'] ?? null,
                ], static fn (mixed $value): bool => $value !== null),
            );
        }

        $uniqueItems = collect($items)
            ->unique(static fn (BulkUpsertRolePermissionItemData $item): string => sprintf(
                '%s:%s',
                (string) ($item->attributes['id_iam_roles'] ?? ''),
                (string) ($item->attributes['id_iam_permissions'] ?? ''),
            ))
            ->values()
            ->all();

        return $uniqueItems;
    }
}
