<?php

namespace App\Modules\IAM\Application\Queries;

use App\Modules\IAM\Domain\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

final readonly class GetUserDetailQuery
{
    public function __construct(
        private UserRepositoryInterface $userRepository
    ) {}

    public function execute(string $id): ?Model
    {
        $id = trim($id);

        if ($id === '') {
            return null;
        }

        return $this->userRepository->findById($id);
    }
}
