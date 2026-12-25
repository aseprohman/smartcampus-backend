<?php

namespace App\Modules\IAM\Presentation\Http\Requests;

use App\Modules\IAM\Application\DTO\BulkUpsertRoutesPermissionItemData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class BulkUpsertRoutesPermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['sometimes', 'integer', Rule::exists('iam_routes_permissions', 'id')],
            'items.*.id_iam_routes' => ['sometimes', 'integer', Rule::exists('iam_routes', 'id')],
            'items.*.id_iam_permissions' => ['sometimes', 'integer', Rule::exists('iam_permissions', 'id')->whereNull('deleted_at')],
        ];
    }

    /**
     * @return array<int, BulkUpsertRoutesPermissionItemData>
     */
    public function toData(): array
    {
        return collect((array) $this->validated('items', []))
            ->map(static function (array $item): BulkUpsertRoutesPermissionItemData {
                return new BulkUpsertRoutesPermissionItemData(
                    id: isset($item['id']) ? (string) $item['id'] : null,
                    attributes: array_filter([
                        'id_iam_routes' => $item['id_iam_routes'] ?? null,
                        'id_iam_permissions' => $item['id_iam_permissions'] ?? null,
                    ], static fn (mixed $value): bool => $value !== null),
                );
            })
            ->values()
            ->all();
    }
}