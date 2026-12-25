<?php

namespace App\Modules\IAM\Application\Services;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use App\Modules\IAM\Application\DTO\SsoUserInfoData;
use App\Modules\IAM\Infrastructure\Eloquent\IamIdentityProviders;
use App\Modules\IAM\Infrastructure\Eloquent\IamLinkedIdentities;
use App\Modules\IAM\Infrastructure\Eloquent\IamUsers;
use App\Modules\IAM\Infrastructure\Eloquent\IamUserProfiles;
use Illuminate\Support\Str;

final class LinkedIdentityService
{
    public function resolveUser(IamIdentityProviders $provider, SsoUserInfoData $identity): IamUsers
    {
        $linkedIdentity = IamLinkedIdentities::query()
            ->with('user.profile')
            ->where('id_iam_identity_providers', $provider->id)
            ->where('provider_subject', $identity->subject)
            ->first();

        if ($linkedIdentity instanceof IamLinkedIdentities && $linkedIdentity->user instanceof IamUsers) {
            $this->syncLinkedIdentity($linkedIdentity, $identity);

            return $linkedIdentity->user->refresh()->loadMissing(['profile', 'roles', 'accessScopes.accessScopeType']);
        }

        $user = $this->resolveExistingUserByVerifiedEmail($provider, $identity);

        if (! $user instanceof IamUsers) {
            $user = $this->autoProvisionUser($provider, $identity);
        }

        if (! $user instanceof IamUsers) {
            throw new ApiException('SSO account is not linked.', 409, ErrorCode::CONFLICT->value, [
                'account' => ['The SSO account is not linked to a local user.'],
            ]);
        }

        $link = new IamLinkedIdentities;
        $link->id_iam_users = $user->id;
        $link->id_iam_identity_providers = $provider->id;
        $link->provider_subject = $identity->subject;
        $link->provider_email = $identity->email;
        $link->provider_username = $identity->preferredUsername;
        $link->save();

        return $user->refresh()->loadMissing(['profile', 'roles', 'accessScopes.accessScopeType']);
    }

    private function resolveExistingUserByVerifiedEmail(IamIdentityProviders $provider, SsoUserInfoData $identity): ?IamUsers
    {
        $metadata = is_array($provider->metadata) ? $provider->metadata : [];
        $linkByVerifiedEmail = (bool) ($metadata['link_by_verified_email'] ?? false);

        if (! $linkByVerifiedEmail || ! $identity->emailVerified || $identity->email === null) {
            return null;
        }

        $this->assertAllowedEmailDomain($provider, $identity->email);

        return IamUsers::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($identity->email)])
            ->whereNull('deleted_at')
            ->first();
    }

    private function autoProvisionUser(IamIdentityProviders $provider, SsoUserInfoData $identity): ?IamUsers
    {
        $metadata = is_array($provider->metadata) ? $provider->metadata : [];
        $autoProvision = (bool) ($metadata['auto_provision_enabled'] ?? false);

        if (! $autoProvision || ! $identity->emailVerified || $identity->email === null) {
            return null;
        }

        $this->assertAllowedEmailDomain($provider, $identity->email);

        $user = new IamUsers;
        $user->username = $this->uniqueUsername($identity);
        $user->email = $identity->email;
        $user->password_hash = bcrypt(Str::random(40));
        $user->status = 'active';
        $user->user_type = 'user';
        $user->email_verified_at = now();
        $user->must_change_password = false;
        $user->is_assignable = true;
        $user->metadata = [
            'provisioned_by' => 'sso',
            'identity_provider_code' => $provider->code,
        ];
        $user->save();

        $profile = new IamUserProfiles;
        $profile->id_iam_users = $user->id;
        $profile->full_name = $identity->displayName();
        $profile->metadata = [
            'identity_provider_code' => $provider->code,
        ];
        $profile->save();

        return $user;
    }

    private function syncLinkedIdentity(IamLinkedIdentities $linkedIdentity, SsoUserInfoData $identity): void
    {
        $linkedIdentity->provider_email = $identity->email;
        $linkedIdentity->provider_username = $identity->preferredUsername;
        $linkedIdentity->save();
    }

    private function assertAllowedEmailDomain(IamIdentityProviders $provider, string $email): void
    {
        $metadata = is_array($provider->metadata) ? $provider->metadata : [];
        $allowedDomains = array_values(array_filter(array_map(
            static fn (mixed $domain): string => strtolower(trim((string) $domain)),
            (array) ($metadata['allowed_domains'] ?? [])
        ), static fn (string $domain): bool => $domain !== ''));

        if ($allowedDomains === []) {
            return;
        }

        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        if ($domain === '' || ! in_array($domain, $allowedDomains, true)) {
            throw new ApiException('SSO email domain is not allowed.', 403, ErrorCode::FORBIDDEN->value);
        }
    }

    private function uniqueUsername(SsoUserInfoData $identity): string
    {
        $base = $identity->preferredUsername
            ?? ($identity->email !== null ? strstr($identity->email, '@', true) : null)
            ?? 'sso-user';

        $candidate = strtolower(preg_replace('/[^a-z0-9._-]+/i', '-', (string) $base) ?: 'sso-user');
        $username = trim($candidate, '-._');
        $username = $username === '' ? 'sso-user' : $username;
        $attempt = $username;
        $suffix = 1;

        while (IamUsers::query()->whereRaw('LOWER(username) = ?', [$attempt])->exists()) {
            $suffix++;
            $attempt = $username.'-'.$suffix;
        }

        return $attempt;
    }
}
