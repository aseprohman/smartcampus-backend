<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class IamRoutesPermissionsResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'id_iam_routes' => $this->resource->id_iam_routes,
            'id_iam_permissions' => $this->resource->id_iam_permissions,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'permission' => $this->resource->permission,
            'route' => $this->resource->route,
        ];
    }
}
