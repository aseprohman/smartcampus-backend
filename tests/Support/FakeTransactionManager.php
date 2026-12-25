<?php

namespace Tests\Support;

use App\Core\Domain\Contracts\TransactionManagerInterface;

final class FakeTransactionManager implements TransactionManagerInterface
{
    public int $runs = 0;

    public function run(callable $callback): mixed
    {
        $this->runs++;

        return $callback();
    }
}
