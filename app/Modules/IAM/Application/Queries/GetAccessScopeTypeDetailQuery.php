<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Infrastructure\Eloquent\IamAccessScopeTypes;

final readonly class GetAccessScopeTypeDetailQuery
{
    public function execute(string $id): ?IamAccessScopeTypes
    {
        return IamAccessScopeTypes::query()->find($id);
    }
}
