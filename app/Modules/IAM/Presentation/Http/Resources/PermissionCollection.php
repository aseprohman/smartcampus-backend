<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class PermissionCollection extends ResourceCollection
{
    public $collects = PermissionResource::class;

    public $preserveKeys = false;
}
