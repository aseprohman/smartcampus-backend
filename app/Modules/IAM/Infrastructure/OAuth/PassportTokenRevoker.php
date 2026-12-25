<?php

namespace App\Modules\IAM\Infrastructure\OAuth;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Core\Shared\Enums\ErrorCode;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Token\Parser as JwtParser;
use Laravel\Passport\Passport;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;
use Throwable;

final class PassportTokenRevoker
{
    public function __construct(
        private readonly TransactionManagerInterface $transactions,
    ) {
    }

    /**
     * @return array{type:string, access_token:?PassportToken, refresh_token:?PassportRefreshToken, family:?array<string, string>, revoked:bool}
     */
    public function revokeAccessToken(PassportToken|string $token): array
    {
        return $this->transactions->run(function () use ($token): array {
            $accessToken = $token instanceof PassportToken
                ? $token
                : $this->findPassportAccessTokenFromPlainToken($token);

            if (! $accessToken instanceof PassportToken) {
                throw new ApiException('Token not found.', 404, ErrorCode::NOT_FOUND->value);
            }

            if (! $accessToken->revoked) {
                $accessToken->forceFill(['revoked' => true])->save();
            }

            $refreshToken = Passport::refreshToken()
                ->newQuery()
                ->where('access_token_id', $accessToken->getKey())
                ->first();

            if ($refreshToken instanceof PassportRefreshToken && ! $refreshToken->revoked) {
                $refreshToken->forceFill(['revoked' => true])->save();
            }

            return [
                'type' => 'access',
                'access_token' => null,
                'refresh_token' => null,
                'family' => null,
                'revoked' => true,
            ];
        });
    }

    private function findPassportAccessTokenFromPlainToken(string $plainToken): ?PassportToken
    {
        $accessTokenId = $this->extractAccessTokenId($plainToken);

        if ($accessTokenId === null) {
            return null;
        }

        $accessToken = Passport::token()->newQuery()->find($accessTokenId);

        return $accessToken instanceof PassportToken ? $accessToken : null;
    }

    private function extractAccessTokenId(string $plainAccessToken): ?string
    {
        try {
            $token = (new JwtParser(new JoseEncoder()))->parse($plainAccessToken);

            return (string) $token->claims()->get('jti');
        } catch (Throwable) {
            return null;
        }
    }
}
