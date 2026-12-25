<?php

namespace App\Modules\IAM\Infrastructure\OAuth;

use Laravel\Passport\Bridge\User;
use Laravel\Passport\Bridge\UserRepository;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\UserEntityInterface;
use RuntimeException;

final class PassportUidUserRepository extends UserRepository
{
    public function getUserEntityByUserCredentials(
        string $username,
        string $password,
        string $grantType,
        ClientEntityInterface $clientEntity
    ): ?UserEntityInterface {
        $provider = $clientEntity->provider ?: config('auth.guards.api.provider');

        if (is_null($model = config('auth.providers.'.$provider.'.model'))) {
            throw new RuntimeException('Unable to determine authentication model from configuration.');
        }

        $user = method_exists($model, 'findForPassport')
            ? (new $model)->findForPassport($username, $clientEntity)
            : (new $model)->where('email', $username)->first();

        if (! $user) {
            return null;
        }

        $isValid = method_exists($user, 'validateForPassportPasswordGrant')
            ? $user->validateForPassportPasswordGrant($password)
            : $this->hasher->check($password, $user->getAuthPassword());

        if (! $isValid) {
            return null;
        }

        $identifier = method_exists($user, 'getPassportIdentifier')
            ? $user->getPassportIdentifier()
            : $user->getAuthIdentifier();

        return new User((string) $identifier);
    }
}
