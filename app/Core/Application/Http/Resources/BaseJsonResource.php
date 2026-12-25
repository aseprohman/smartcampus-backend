<?php

namespace App\Core\Application\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseJsonResource extends JsonResource
{
    public static $wrap = null;

    public function with(Request $request): array
    {
        $meta = [];
        $requestId = $request->header('X-Request-Id');

        if (is_string($requestId) && $requestId !== '') {
            $meta['correlation_id'] = $requestId;
        }

        return [
            'success' => true,
            'meta' => (object) $meta,
        ];
    }
}
