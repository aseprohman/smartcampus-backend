<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class PermissionResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->formatIntegerId($this->resource->id),
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'module' => $this->resource->module,
            'category' => $this->resource->category,
            'route_codes' => $this->resource->routeCodes(),
            'status' => $this->resource->status,
            'is_system' => (bool) $this->resource->is_system,
            'is_assignable' => (bool) $this->resource->is_assignable,
            'is_generated' => (bool) ($this->resource->is_generated ?? false),
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'system_module' => $this->resource->systemModule,
            'system_feature' => $this->resource->systemFeature,
            //'deleted_at' => $this->formatDateTime($this->resource->deleted_at),
            //'roles' => $this->whenLoaded('roles', fn (): array => $this->formatRoles()),
            //'users' => $this->whenLoaded('users', fn (): array => $this->formatUsers()),
            //'route_permissions' => $this->whenLoaded('routePermissions', fn (): array => $this->formatRoutePermissions()),
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }

    private function formatRoles(): array
    {
        return $this->resource->roles
            ->map(static function ($role): array {
                return [
                    'id' => $role->id,
                    'code' => $role->code,
                    'name' => $role->name,
                    'status' => $role->status,
                    'is_system' => (bool) $role->is_system,
                    'is_assignable' => (bool) $role->is_assignable,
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
                    'is_allowed' => (bool) ($user->pivot?->is_allowed ?? true),
                ];
            })
            ->values()
            ->all();
    }

    private function formatRoutePermissions(): array
    {
        return $this->resource->routePermissions
            ->map(static function ($routePermission): array {
                return [
                    'id' => (int) $routePermission->id,
                    'route_name' => $routePermission->route_name,
                    'module' => $routePermission->module,
                    'method' => $routePermission->method,
                    'uri_pattern' => $routePermission->uri_pattern,
                    'permission_id' => $this->formatIntegerId($routePermission->permission_id),
                    'permission_code' => $routePermission->permission_code,
                    'created_at' => $this->formatDateTime($routePermission->created_at),
                    'updated_at' => $this->formatDateTime($routePermission->updated_at),
                ];
            })
            ->values()
            ->all();
    }

    private function formatIntegerId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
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
