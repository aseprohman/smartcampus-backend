<?php

namespace App\Core\Application\Support;

final class ProjectJobStackPlanner
{
    /**
     * @return array<int, array{name: string, artisan: array<int, string>}>
     */
    public function build(
        bool $queueOnly = false,
        bool $schedulerOnly = false,
        bool $useHorizon = false,
        ?string $connection = null,
        ?string $queue = null,
        int $tries = 1,
        int $timeout = 0,
        bool $stopWhenEmpty = false,
    ): array {
        $plan = [];

        if (! $schedulerOnly) {
            $plan[] = $useHorizon
                ? $this->horizonPlan()
                : $this->queueWorkerPlan(
                    $connection ?: (string) config('queue.default', 'database'),
                    $queue,
                    $tries,
                    $timeout,
                    $stopWhenEmpty,
                );
        }

        if (! $queueOnly) {
            $plan[] = $this->schedulerPlan();
        }

        return $plan;
    }

    /**
     * @return array{name: string, artisan: array<int, string>}
     */
    private function queueWorkerPlan(
        string $connection,
        ?string $queue,
        int $tries,
        int $timeout,
        bool $stopWhenEmpty,
    ): array {
        $artisan = [
            'queue:work',
            $connection,
            '--tries='.$tries,
            '--timeout='.$timeout,
        ];

        if (filled($queue)) {
            $artisan[] = '--queue='.$queue;
        }

        if ($stopWhenEmpty) {
            $artisan[] = '--stop-when-empty';
        }

        return [
            'name' => 'queue',
            'artisan' => $artisan,
        ];
    }

    /**
     * @return array{name: string, artisan: array<int, string>}
     */
    private function schedulerPlan(): array
    {
        return [
            'name' => 'scheduler',
            'artisan' => ['schedule:work'],
        ];
    }

    /**
     * @return array{name: string, artisan: array<int, string>}
     */
    private function horizonPlan(): array
    {
        return [
            'name' => 'horizon',
            'artisan' => ['horizon'],
        ];
    }
}
