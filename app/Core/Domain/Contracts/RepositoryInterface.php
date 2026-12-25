<?php

namespace App\Core\Domain\Contracts;

interface RepositoryInterface
{
    public function findById(string $id): mixed;
}
