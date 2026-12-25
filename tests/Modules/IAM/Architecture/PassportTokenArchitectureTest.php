<?php

namespace Tests\Modules\IAM\Architecture;

final class PassportTokenArchitectureTest extends IamArchitectureTestCase
{
    public function test_primary_auth_paths_do_not_call_issue_pair_directly(): void
    {
        $authService = $this->readFile($this->rootPath('app/Modules/IAM/Application/Services/AuthService.php'));
        $loginSlice = $this->sliceBetween($authService, 'public function login', 'public function verifyMfa');
        $verifyMfaSlice = $this->sliceBetween($authService, 'public function verifyMfa', 'public function logout');

        self::assertStringNotContainsString('issuePair(', $loginSlice);
        self::assertStringNotContainsString('issuePair(', $verifyMfaSlice);

        $files = [
            $this->rootPath('app/Modules/IAM/Application/Actions/RefreshTokenAction.php'),
            $this->rootPath('app/Modules/IAM/Application/Actions/LogoutAction.php'),
            $this->rootPath('app/Modules/IAM/Application/Actions/RevokeTokenAction.php'),
        ];

        $this->assertFilesDoNotContainPatterns(
            $files,
            ['issue_pair' => '/issuePair\(/'],
            'Primary refresh/logout/revoke paths must not call legacy TokenService::issuePair().'
        );
    }

    public function test_legacy_iam_token_guard_does_not_call_auth_guard_passport_directly(): void
    {
        $provider = $this->readFile($this->rootPath('app/Modules/IAM/Infrastructure/IAMServiceProvider.php'));

        self::assertStringNotContainsString("Auth::guard('passport')", $provider);
        self::assertStringNotContainsString('->user($request)', $provider);
    }

    public function test_primary_auth_paths_do_not_depend_on_token_service_directly(): void
    {
        $files = [
            $this->rootPath('app/Modules/IAM/Application/Services/AuthService.php'),
            $this->rootPath('app/Modules/IAM/Application/Actions/RevokeTokenAction.php'),
        ];

        $this->assertFilesDoNotContainPatterns(
            $files,
            ['token_service' => '/TokenService/'],
            'Primary auth revoke/logout flow must not depend on legacy TokenService.'
        );

        self::assertStringContainsString(
            'PassportTokenRevoker',
            $this->readFile($this->rootPath('app/Modules/IAM/Application/Services/AuthService.php'))
        );
        self::assertStringContainsString(
            'PassportTokenRevoker',
            $this->readFile($this->rootPath('app/Modules/IAM/Application/Actions/RevokeTokenAction.php'))
        );
    }

    public function test_oauth_client_runtime_revocation_does_not_write_legacy_token_family_table(): void
    {
        $service = $this->readFile($this->rootPath('app/Modules/IAM/Application/Services/OAuthClientService.php'));
        $slice = $this->sliceBetween($service, 'private function revokeRuntimeArtifacts', 'private function resolvePassportUserProvider');

        self::assertStringNotContainsString('tokenFamilies()', $slice);
        self::assertStringNotContainsString('OAuthTokenFamily', $slice);
    }

    public function test_runtime_oauth_relationships_stay_bound_to_passport_models(): void
    {
        $user = $this->readFile($this->rootPath('app/Modules/IAM/Infrastructure/Eloquent/IamUsers.php'));
        $client = $this->readFile($this->rootPath('app/Modules/IAM/Infrastructure/Eloquent/OAuthClient.php'));

        self::assertStringContainsString('use Laravel\\Passport\\Token as PassportToken;', $user);
        self::assertStringContainsString('use Laravel\\Passport\\RefreshToken as PassportRefreshToken;', $user);
        self::assertStringContainsString('use Laravel\\Passport\\AuthCode as PassportAuthCode;', $user);
        self::assertStringContainsString('return $this->hasMany(PassportToken::class, \'user_id\', \'uid\');', $user);

        self::assertStringContainsString('use Laravel\\Passport\\Token as PassportToken;', $client);
        self::assertStringContainsString('use Laravel\\Passport\\RefreshToken as PassportRefreshToken;', $client);
        self::assertStringContainsString('use Laravel\\Passport\\AuthCode as PassportAuthCode;', $client);
        self::assertStringContainsString('return $this->hasMany(PassportToken::class, \'client_id\');', $client);
    }

    private function sliceBetween(string $contents, string $from, string $to): string
    {
        $start = strpos($contents, $from);
        $end = strpos($contents, $to);

        if ($start === false || $end === false || $end <= $start) {
            return $contents;
        }

        return substr($contents, $start, $end - $start);
    }
}
