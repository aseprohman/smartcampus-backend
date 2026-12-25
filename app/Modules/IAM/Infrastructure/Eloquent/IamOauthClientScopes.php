<?php

namespace App\Modules\IAM\Infrastructure\Eloquent;

use App\Core\Shared\Traits\InteractsWithUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['oauth_client_id', 'oauth_scope_id'])]
class IamOauthClientScopes extends Model
{
    use InteractsWithUuid;

    protected $table = 'iam_oauth_client_scopes';

    public function oauthClient(): BelongsTo
    {
        return $this->belongsTo(OAuthClient::class, 'oauth_client_id');
    }

    public function oauthScope(): BelongsTo
    {
        return $this->belongsTo(IamOauthScopes::class, 'oauth_scope_id');
    }
}
