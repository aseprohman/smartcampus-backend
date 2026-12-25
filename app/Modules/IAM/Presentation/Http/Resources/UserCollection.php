<?php

namespace App\Modules\IAM\Presentation\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class UserCollection extends ResourceCollection
{
    public $collects = UserResource::class;

    public $preserveKeys = false;
}
