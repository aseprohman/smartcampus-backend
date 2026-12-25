<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\SessionRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetSessionDetailQuery
{
    public function __construct(
        private SessionRepositoryInterface $sessions
    ) {}

    public function execute(string $sessionId): ?Model
    {
        return $this->sessions->findById(trim($sessionId));
    }
}
