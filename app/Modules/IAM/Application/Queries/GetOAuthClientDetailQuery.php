<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\OAuthClientRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetOAuthClientDetailQuery
{
    public function __construct(
        private OAuthClientRepositoryInterface $clients
    ) {}

    public function execute(string $id, bool $withTrashed = false): ?Model
    {
        return $withTrashed
            ? $this->clients->findByIdIncludingTrashed(trim($id))
            : $this->clients->findById(trim($id));
    }
}
