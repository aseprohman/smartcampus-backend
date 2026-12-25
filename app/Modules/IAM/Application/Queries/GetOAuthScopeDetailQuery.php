<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Infrastructure\Eloquent\IamOauthScopes;

final readonly class GetOAuthScopeDetailQuery
{
    public function execute(string $id): ?IamOauthScopes
    {
        return IamOauthScopes::query()->find($id);
    }
}
