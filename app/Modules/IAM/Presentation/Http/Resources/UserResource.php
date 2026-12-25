<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class UserResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'username' => $this->resource->username,
            'email' => $this->resource->email,
            'status' => $this->resource->status,
            'user_type' => $this->resource->user_type,
            'is_system' => (bool) $this->resource->is_system,
            'is_assignable' => (bool) $this->resource->is_assignable,
            'password_policy_id' => $this->resource->id_iam_password_policies,
            'email_verified_at' => $this->formatDateTime($this->resource->email_verified_at),
            'last_login_at' => $this->formatDateTime($this->resource->last_login_at),
            'locked_at' => $this->formatDateTime($this->resource->locked_at),
            'must_change_password' => (bool) $this->resource->must_change_password,
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
            'deleted_at' => $this->formatDateTime($this->resource->deleted_at),
            'profile' => $this->whenLoaded('profile', fn (): ?array => $this->formatProfile()),
            'mapping' => $this->whenLoaded('mapping', fn (): ?array => $this->formatMapping()),
            'roles' => $this->whenLoaded('roles', fn (): array => $this->formatRoles()),
            'direct_permissions' => $this->whenLoaded('directPermissions', fn (): array => $this->formatDirectPermissions()),
            'access_scopes' => $this->whenLoaded('accessScopes', fn (): array => $this->formatAccessScopes()),
        ];
    }

    private function formatMapping(): ?array
    {
        $mapping = $this->resource->mapping;
        if ($mapping === null) {
            return null;
        }

        return [
            'id_mahasiswa' => $mapping->id_mahasiswa,
            'id_dosen_staff' => $mapping->id_dosen_staff,
            'id_pmb_calon' => $mapping->id_pmb_calon,
        ];
    }

    public function with(Request $request): array
    {
        return [];
    }

    private function formatProfile(): ?array
    {
        $profile = $this->resource->profile;

        if ($profile === null) {
            return null;
        }

        return [
            'id' => $profile->id,
            'first_name' => $profile->first_name,
            'last_name' => $profile->last_name,
            'full_name' => $profile->full_name,
            'phone' => $profile->phone,
            'locale' => $profile->locale,
            'timezone' => $profile->timezone,
            'bio' => $profile->bio,
            'has_avatar' => filled($profile->avatar_path),
            'created_at' => $this->formatDateTime($profile->created_at),
            'updated_at' => $this->formatDateTime($profile->updated_at),
        ];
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

    private function formatDirectPermissions(): array
    {
        return $this->resource->directPermissions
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
                    'is_allowed' => (bool) ($permission->pivot?->is_allowed ?? true),
                ];
            })
            ->values()
            ->all();
    }

    private function formatAccessScopes(): array
    {
        return $this->resource->accessScopes
            ->map(static function ($accessScope): array {
                return [
                    'id' => $accessScope->id,
                    'access_scope_type_id' => $accessScope->id_iam_access_scope_types,
                    'scope_value' => $accessScope->scope_value,
                    'access_scope_type' => $accessScope->relationLoaded('accessScopeType')
                        ? [
                            'id' => $accessScope->accessScopeType->id,
                            'code' => $accessScope->accessScopeType->code,
                            'name' => $accessScope->accessScopeType->name,
                            'status' => $accessScope->accessScopeType->status,
                            'is_system' => (bool) $accessScope->accessScopeType->is_system,
                            'sort_order' => (int) $accessScope->accessScopeType->sort_order,
                        ]
                        : null,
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
