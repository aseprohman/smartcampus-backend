<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Passport\AuthCode as PassportAuthCode;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Laravel\Passport\RefreshToken as PassportRefreshToken;
use Laravel\Passport\Token as PassportToken;

class IamUsers extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens;
    use InteractsWithIntegerKey;
    use SoftDeletes;

    protected $table = 'iam_users';

    protected $hidden = [
        'password_hash',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            if (blank($user->uid)) {
                $user->uid = (string) Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'locked_at' => 'datetime',
            'must_change_password' => 'boolean',
            'is_system' => 'boolean',
            'is_assignable' => 'boolean',
            'metadata' => 'array',
            'deleted_at' => 'datetime',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(IamUserProfiles::class, 'id_iam_users');
    }

    public function mapping(): HasOne
    {
        return $this->hasOne(IamUsersMapping::class, 'id_iam_users');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(IamRoles::class, 'iam_user_roles', 'id_iam_users', 'id_iam_roles')
            ->withTimestamps();
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(IamUserRoles::class, 'id_iam_users');
    }

    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(IamPermissions::class, 'iam_user_permissions', 'id_iam_users', 'id_iam_permissions')
            ->withPivot(['is_allowed'])
            ->withTimestamps();
    }

    public function directRoutePermissions(): BelongsToMany
    {
        return $this->belongsToMany(IamRoutesPermissions::class, 'iam_user_route_permissions', 'id_iam_users', 'id_iam_routes_permissions')
            ->withPivot(['is_allowed'])
            ->withTimestamps();
    }

    public function userPermissions(): HasMany
    {
        return $this->hasMany(IamUserPermissions::class, 'id_iam_users');
    }

    public function accessScopes(): HasMany
    {
        return $this->hasMany(IamUserAccessScopes::class, 'id_iam_users');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(IamSessions::class, 'id_iam_users');
    }

    public function loginAttempts(): HasMany
    {
        return $this->hasMany(IamLoginAttempts::class, 'id_iam_users');
    }

    public function mfaMethods(): HasMany
    {
        return $this->hasMany(IamMfaMethods::class, 'id_iam_users');
    }

    public function mfaChallenges(): HasMany
    {
        return $this->hasMany(IamMfaChallenges::class, 'id_iam_users');
    }

    public function passwordResetTokens(): HasMany
    {
        return $this->hasMany(IamPasswordResetTokens::class, 'id_iam_users');
    }

    public function oauthTokenFamilies(): HasMany
    {
        // Legacy metadata relation only. Runtime token family state belongs to Passport oauth_* tables.
        return $this->hasMany(IamOauthTokenFamilies::class, 'user_id');
    }

    public function oauthAccessTokens(): HasMany
    {
        return $this->hasMany(PassportToken::class, 'user_id', 'uid');
    }

    public function oauthRefreshTokens(): HasManyThrough
    {
        return $this->hasManyThrough(
            PassportRefreshToken::class,
            PassportToken::class,
            'user_id',
            'access_token_id',
            'uid',
            'id'
        );
    }

    public function oauthAuthCodes(): HasMany
    {
        return $this->hasMany(PassportAuthCode::class, 'user_id', 'uid');
    }

    public function linkedIdentities(): HasMany
    {
        return $this->hasMany(IamLinkedIdentities::class, 'id_iam_users');
    }

    public function passwordPolicy(): BelongsTo
    {
        return $this->belongsTo(IamPasswordPolicies::class, 'id_iam_password_policies');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeLocked(Builder $query): Builder
    {
        return $query->whereNotNull('locked_at');
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_assignable', true);
    }

    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('is_system', true);
    }

    public function scopeHuman(Builder $query): Builder
    {
        return $query->where('user_type', 'user');
    }

    public function isSystemRecord(): bool
    {
        return (bool) ($this->is_system ?? false);
    }

    public function isAssignable(): bool
    {
        return (bool) ($this->is_assignable ?? true);
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->deleted_at === null;
    }

    public function findForPassport(string $identifier): ?self
    {
        $normalized = strtolower(trim($identifier));

        if ($normalized === '') {
            return null;
        }

        return static::query()
            ->where(function (Builder $query) use ($normalized): void {
                $query->whereRaw('LOWER(username) = ?', [$normalized])
                    ->orWhereRaw('LOWER(email) = ?', [$normalized]);
            })
            ->first();
    }

    public function validateForPassportPasswordGrant(string $password): bool
    {
        return Hash::check($password, (string) $this->password_hash);
    }

    public function getPassportIdentifierName(): string
    {
        return 'uid';
    }

    public function getPassportIdentifier(): string
    {
        return (string) $this->uid;
    }

    public function scopeWherePassportIdentifier(Builder $query, string $identifier): Builder
    {
        return $query->where($this->getPassportIdentifierName(), $identifier);
    }
}
