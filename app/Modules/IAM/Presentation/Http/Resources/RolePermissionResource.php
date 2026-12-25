<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class RolePermissionResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->formatIntegerId($this->resource->id),
            'id_iam_roles' => $this->formatIntegerId($this->resource->id_iam_roles),
            'id_iam_permissions' => $this->formatIntegerId($this->resource->id_iam_permissions),
            'role_code' => $this->resource->role_code,
            'role_name' => $this->resource->role_name,
            'permission_code' => $this->resource->permission_code,
            'permission_name' => $this->resource->permission_name,
            'system_module' => $this->formatSystemModule(),
            'system_feature' => $this->formatSystemFeature(),
            'label' => $this->resource->label,
            'created_at' => $this->formatDateTime($this->resource->created_at),
            'updated_at' => $this->formatDateTime($this->resource->updated_at),
        ];
    }

    public function with(Request $request): array
    {
        return [];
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

    private function formatIntegerId(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function formatSystemModule(): ?array
    {
        $module = $this->resource->permission?->systemModule;

        if ($module === null) {
            $module = (object) [
                'id' => $this->resource->system_module_id ?? null,
                'module' => $this->resource->system_module_module ?? null,
                'description' => $this->resource->system_module_description ?? null,
                'namespace' => $this->resource->system_module_namespace ?? null,
            ];
        }

        if ($module->id === null && blank($module->module ?? null)) {
            return null;
        }

        return [
            'id' => $this->formatIntegerId($module->id ?? null),
            'module' => $module->module ?? null,
            'description' => $module->description ?? null,
            'namespace' => $module->namespace ?? null,
            'label' => $module->module ?? null,
        ];
    }

    private function formatSystemFeature(): ?array
    {
        $feature = $this->resource->permission?->systemFeature;

        if ($feature === null) {
            $feature = (object) [
                'id' => $this->resource->system_feature_id ?? null,
                'id_system_modules' => $this->resource->system_feature_id_system_modules ?? null,
                'features_folder' => $this->resource->system_feature_features_folder ?? null,
                'description' => $this->resource->system_feature_description ?? null,
                'namespace' => $this->resource->system_feature_namespace ?? null,
            ];
        }

        if ($feature->id === null && blank($feature->features_folder ?? null)) {
            return null;
        }

        return [
            'id' => $this->formatIntegerId($feature->id ?? null),
            'id_system_modules' => $this->formatIntegerId($feature->id_system_modules ?? null),
            'features_folder' => $feature->features_folder ?? null,
            'description' => $feature->description ?? null,
            'namespace' => $feature->namespace ?? null,
            'label' => $feature->features_folder ?? null,
        ];
    }
}
