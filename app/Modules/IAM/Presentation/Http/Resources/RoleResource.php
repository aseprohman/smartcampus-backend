<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class RoleResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'status' => $this->resource->status,
            'is_system' => (bool) $this->resource->is_system,
            'is_assignable' => (bool) $this->resource->is_assignable,
            'is_lock' => (bool) $this->resource->is_lock,
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'deleted_at' => $this->formatDateTime($this->resource->deleted_at),
            'permissions' => $this->whenLoaded('permissions', fn (): array => $this->formatPermissions()),
            'users' => $this->whenLoaded('users', fn (): array => $this->formatUsers()),
            'access_scope_types' => $this->whenLoaded('accessScopeTypes', fn (): array => $this->formatAccessScopeTypes()),
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }

    private function formatPermissions(): array
    {
        return $this->resource->permissions
            ->map(static function ($permission): array {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'module' => $permission->module,
                    'category' => $permission->category,
                    'status' => $permission->status,
                    'is_system' => (bool) $permission->is_system,
                    'is_assignable' => (bool) $permission->is_assignable,
                    'route_codes' => $permission->routeCodes(),
                ];
            })
            ->values()
            ->all();
    }

    private function formatUsers(): array
    {
        return $this->resource->users
            ->map(static function ($user): array {
                return [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'status' => $user->status,
                    'user_type' => $user->user_type,
                    'is_system' => (bool) $user->is_system,
                    'is_assignable' => (bool) $user->is_assignable,
                ];
            })
            ->values()
            ->all();
    }

    private function formatAccessScopeTypes(): array
    {
        return $this->resource->accessScopeTypes
            ->map(static function ($accessScopeType): array {
                return [
                    'id' => $accessScopeType->id,
                    'code' => $accessScopeType->code,
                    'name' => $accessScopeType->name,
                    'description' => $accessScopeType->description,
                    'status' => $accessScopeType->status,
                    'is_system' => (bool) $accessScopeType->is_system,
                    'sort_order' => (int) $accessScopeType->sort_order,
                ];
            })
            ->values()
            ->all();
    }

    private function formatDateTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_string($value) && $value !== '') {
            return $value;
        }

        return null;
    }
}
