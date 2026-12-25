<?php

namespace App\Core\Infrastructure\Observability;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HealthCheckService
{
    public function check(): array
    {
        return [
            'status' => $this->isHealthy() ? 'ok' : 'error',
            'checks' => [
                'database' => $this->database(),
                'cache' => $this->cache(),
            ],
            'timestamp' => now()->toISOString(),
        ];
    }

    public function isHealthy(): bool
    {
        foreach ([$this->database(), $this->cache()] as $check) {
            if ($check['status'] !== 'ok') {
                return false;
            }
        }

        return true;
    }

    private function database(): array
    {
        try {
            DB::select('select 1');
            return ['status' => 'ok'];
        } catch (Throwable $exception) {
            return ['status' => 'error', 'message' => $exception->getMessage()];
        }
    }

    private function cache(): array
    {
        try {
            $key = 'health_check_' . now()->timestamp;
            Cache::put($key, true, 10);

            return ['status' => Cache::get($key) === true ? 'ok' : 'error'];
        } catch (Throwable $exception) {
            return ['status' => 'error', 'message' => $exception->getMessage()];
        }
    }
}
