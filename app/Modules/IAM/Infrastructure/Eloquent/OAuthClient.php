<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

class OAuthClient extends Model
{
    use InteractsWithUuid;

    protected $table = 'oauth_clients';

    protected $guarded = [];

    protected $hidden = [
        'secret',
    ];

    protected function casts(): array
    {
        return [
            'grant_types' => 'array',
            'redirect_uris' => 'array',
            'revoked' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('revoked', false);
    }

    public function scopeNotRevoked(Builder $query): Builder
    {
        return $query->where('revoked', false);
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->where('revoked', false);
        });
    }

    public function isAssignable(): bool
    {
        return true;
    }

    public function isRevoked(): bool
    {
        return (bool) ($this->revoked ?? false);
    }

    public function isActive(): bool
    {
        if ((bool) ($this->revoked ?? false)) {
            return false;
        }

        return true;
    }

    public function tokenFamilies(): HasMany
    {
        // Legacy metadata relation only. Runtime token family state belongs to Passport oauth_* tables.
        return $this->hasMany(IamOauthTokenFamilies::class, 'client_id');
    }

    public function accessTokens(): HasMany
    {
        return $this->hasMany(PassportToken::class, 'client_id');
    }

    public function refreshTokens(): HasManyThrough
    {
        return $this->hasManyThrough(
            PassportRefreshToken::class,
            PassportToken::class,
            'client_id',
            'access_token_id',
            'id',
            'id'
        );
    }

    public function authCodes(): HasMany
    {
        return $this->hasMany(PassportAuthCode::class, 'client_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(IamSessions::class, 'id_oauth_clients');
    }

    protected function clientId(): Attribute
    {
        return Attribute::get(fn (): string => (string) $this->getKey());
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn (): ?string => null);
    }

    protected function type(): Attribute
    {
        return Attribute::get(fn (): string => $this->secret === null ? 'public' : 'confidential');
    }

    protected function status(): Attribute
    {
        return Attribute::get(fn (): string => $this->revoked ? 'revoked' : 'active');
    }

    protected function allowedOrigins(): Attribute
    {
        return Attribute::get(fn (): array => []);
    }

    protected function scopes(): Attribute
    {
        return Attribute::get(fn (): array => []);
    }

    protected function pkceRequired(): Attribute
    {
        return Attribute::get(fn (): bool => false);
    }

    protected function revokedAt(): Attribute
    {
        return Attribute::get(fn (): mixed => $this->revoked ? $this->updated_at : null);
    }

    protected function expiresAt(): Attribute
    {
        return Attribute::get(fn (): mixed => null);
    }

    protected function deletedAt(): Attribute
    {
        return Attribute::get(fn (): mixed => null);
    }

    protected function clientSecretHash(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->secret);
    }
}
