<?php

namespace App\Core\Domain\Contracts;

interface TransactionManagerInterface
{
    public function run(callable $callback): mixed;
}
