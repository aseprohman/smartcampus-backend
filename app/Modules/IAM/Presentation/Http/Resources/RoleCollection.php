<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class RoleCollection extends ResourceCollection
{
    public $collects = RoleResource::class;

    public $preserveKeys = false;
}
