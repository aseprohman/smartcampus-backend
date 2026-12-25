<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use DateTimeInterface;
use Illuminate\Http\Request;

final class RoutePermissionResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->formatIntegerId($this->resource->id),
            'id_iam_routes' => $this->formatIntegerId($this->resource->id_iam_routes),
            'id_iam_permissions' => $this->formatIntegerId($this->resource->id_iam_permissions),
            'route_name' => $this->resource->route_name,
            'module' => $this->resource->module,
            'method' => $this->resource->method,
            'uri_pattern' => $this->resource->uri_pattern,
            'permission_code' => $this->resource->permission_code,
            'permission_name' => $this->resource->permission_name,
            'label' => $this->resource->permission_name,
            'permission_id' => $this->formatIntegerId($this->resource->permission_id),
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
}
