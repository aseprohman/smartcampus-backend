#!/usr/bin/env bash

set -euo pipefail

APP_CONTAINER="smartkampus-backend-laravel"
PODMAN=(podman)

if [[ -n "${PODMAN_STORAGE_ROOT:-}" ]]; then
    PODMAN+=(--root "${PODMAN_STORAGE_ROOT}")
fi

if [[ -n "${PODMAN_RUN_ROOT:-}" ]]; then
    PODMAN+=(--runroot "${PODMAN_RUN_ROOT}")
fi

artisan() {
    "${PODMAN[@]}" exec "${APP_CONTAINER}" php artisan "$@"
}

# Refresh configuration and flush every Redis database used by the application.
artisan config:clear

if ! "${PODMAN[@]}" exec -i "${APP_CONTAINER}" php <<'PHP'
<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

chdir('/var/www/html');

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connections = array_values(array_filter(
    array_keys((array) config('database.redis', [])),
    static fn (string $connection): bool => ! in_array($connection, ['client', 'options'], true),
));
$failed = false;

foreach ($connections as $connection) {
    try {
        Redis::connection($connection)->ping();
        echo "Redis connection is ready: {$connection}\n";
    } catch (Throwable $throwable) {
        $failed = true;
        fwrite(STDERR, "Redis connection failed: {$connection} (".$throwable::class.")\n");
    }
}

try {
    $mongo = DB::connection((string) config('audit.detail_connection', 'mongodb'));
    $result = $mongo->getDatabase()->command(['ping' => 1])->toArray();

    if ((float) ($result[0]->ok ?? 0) !== 1.0) {
        throw new RuntimeException('MongoDB ping did not return ok=1.');
    }

    echo "MongoDB audit connection is ready.\n";
} catch (Throwable $throwable) {
    $failed = true;
    fwrite(STDERR, "MongoDB audit connection failed (".$throwable::class.")\n");
}

if (! $failed) {
    try {
        Redis::connection('default')->flushall();
        echo "All Redis databases were flushed.\n";
    } catch (Throwable $throwable) {
        $failed = true;
        fwrite(STDERR, "Redis FLUSHALL failed (".$throwable::class.")\n");
    }
}

if (! $failed) {
    $runtimeTables = [
        [
            'connection' => config('queue.connections.database.connection'),
            'table' => config('queue.connections.database.table', 'jobs'),
            'label' => 'database queue',
        ],
        [
            'connection' => config('queue.batching.database'),
            'table' => config('queue.batching.table', 'job_batches'),
            'label' => 'job batches',
        ],
        [
            'connection' => config('queue.failed.database'),
            'table' => config('queue.failed.table', 'failed_jobs'),
            'label' => 'failed jobs',
        ],
        [
            'connection' => config('session.connection'),
            'table' => config('session.table', 'sessions'),
            'label' => 'database sessions',
            'optional' => true,
        ],
        [
            'connection' => config('cache.stores.database.connection'),
            'table' => config('cache.stores.database.table', 'cache'),
            'label' => 'database cache',
        ],
        [
            'connection' => config('cache.stores.database.lock_connection')
                ?: config('cache.stores.database.connection'),
            'table' => config('cache.stores.database.lock_table') ?: 'cache_locks',
            'label' => 'database cache locks',
        ],
        [
            'connection' => config('pulse.storage.database.connection'),
            'table' => 'pulse_entries',
            'label' => 'Pulse entries',
        ],
        [
            'connection' => config('pulse.storage.database.connection'),
            'table' => 'pulse_aggregates',
            'label' => 'Pulse aggregates',
        ],
        [
            'connection' => config('pulse.storage.database.connection'),
            'table' => 'pulse_values',
            'label' => 'Pulse values',
        ],
    ];

    $groupedTables = [];

    foreach ($runtimeTables as $runtimeTable) {
        $connection = trim((string) ($runtimeTable['connection'] ?? ''));
        $table = (string) ($runtimeTable['table'] ?? '');

        if ($connection !== '' && ! is_array(config("database.connections.{$connection}"))) {
            if ((bool) ($runtimeTable['optional'] ?? false)) {
                echo "Runtime table reset skipped: {$runtimeTable['label']} uses unavailable connection {$connection}.\n";
                continue;
            }

            $failed = true;
            fwrite(STDERR, "Runtime table reset requires unavailable database connection {$connection} for {$runtimeTable['label']}.\n");
            continue;
        }

        if (preg_match('/^[a-z_][a-z0-9_]*$/', $table) !== 1) {
            $failed = true;
            fwrite(STDERR, "Invalid runtime table configuration for {$runtimeTable['label']}.\n");
            continue;
        }

        $key = ($connection !== '' ? $connection : 'default').':'.$table;
        $groupedTables[$connection][$key] = [
            'table' => $table,
            'label' => $runtimeTable['label'],
        ];
    }

    foreach ($groupedTables as $connection => $tables) {
        try {
            $database = DB::connection($connection !== '' ? $connection : null);
            $schema = $connection !== ''
                ? Schema::connection($connection)
                : Schema::getFacadeRoot();

            $database->transaction(function () use ($database, $schema, $tables): void {
                foreach ($tables as $runtimeTable) {
                    if (! $schema->hasTable($runtimeTable['table'])) {
                        echo "Runtime table is not present, skipped: {$runtimeTable['table']}\n";
                        continue;
                    }

                    $deleted = $database->table($runtimeTable['table'])->delete();
                    echo "Runtime table reset: {$runtimeTable['table']} ({$deleted} rows, {$runtimeTable['label']}).\n";
                }
            });
        } catch (Throwable $throwable) {
            $failed = true;
            $name = $connection !== '' ? $connection : 'default';
            fwrite(STDERR, "Runtime table reset failed on database connection {$name} (".$throwable::class.").\n");
        }
    }
}

exit($failed ? 1 : 0);
PHP
then
    echo "A required Redis, MongoDB, or runtime-table reset failed." >&2
    echo "Review the connection error above before retrying." >&2
    exit 1
fi

artisan optimize:clear
artisan config:cache
artisan queue:restart
artisan horizon:terminate

echo "Laravel runtime reset completed: Redis, queues, jobs, batches, failed jobs, sessions, caches, locks, Pulse, and compiled caches were cleared."
