<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use App\Core\Application\Http\Resources\BaseJsonResource;
use Illuminate\Http\Request;

final class IamRouteResource extends BaseJsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'method' => $this->resource->method,
            'uri_pattern' => $this->resource->uri_pattern,
            'permission_code' => $this->resource->permission_code,
            'label' => $this->resource->label,
            'created_at' => $this->resource->created_at,
            'updated_at' => $this->resource->updated_at,
            'notes' => $this->resource->notes,
        ];
    }
}
