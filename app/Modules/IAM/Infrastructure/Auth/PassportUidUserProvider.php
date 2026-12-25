<?php

namespace App\Modules\IAM\Infrastructure\Auth;

use Illuminate\Auth\EloquentUserProvider;

final class PassportUidUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier)
    {
        $model = $this->createModel();
        $column = method_exists($model, 'getPassportIdentifierName')
            ? $model->getPassportIdentifierName()
            : 'uid';

        return $this->newModelQuery($model)
            ->where($column, $identifier)
            ->first();
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $model = $this->createModel();
        $column = method_exists($model, 'getPassportIdentifierName')
            ? $model->getPassportIdentifierName()
            : 'uid';

        $retrievedModel = $this->newModelQuery($model)
            ->where($column, $identifier)
            ->first();

        if (! $retrievedModel) {
            return;
        }

        $rememberToken = $retrievedModel->getRememberToken();

        return $rememberToken && hash_equals($rememberToken, $token) ? $retrievedModel : null;
    }
}
