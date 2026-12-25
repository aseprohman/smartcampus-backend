<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithIntegerKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id_iam_users',
    'id_iam_identity_providers',
    'provider_subject',
    'provider_email',
    'provider_username',
])]
class IamLinkedIdentities extends Model
{
    use InteractsWithIntegerKey;

    protected $table = 'iam_linked_identities';

    public function user(): BelongsTo
    {
        return $this->belongsTo(IamUsers::class, 'id_iam_users');
    }

    public function identityProvider(): BelongsTo
    {
        return $this->belongsTo(IamIdentityProviders::class, 'id_iam_identity_providers');
    }
}
