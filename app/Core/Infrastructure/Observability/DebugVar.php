<?php

namespace App\Core\Infrastructure\Observability;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class DebugVar
{
    public static function dump($data): void
    {
        print("<pre>");
        print_r($data);
        print("</pre>");
    }
}
