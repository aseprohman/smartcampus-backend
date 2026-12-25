<?php

namespace App\Core\Application\Commands;

use App\Core\Application\Support\ProjectJobStackPlanner;
use Illuminate\Console\Command;
use Laravel\Horizon\Horizon;
use Symfony\Component\Process\Process;

final class StartBackgroundStackCommand extends Command
{
    protected $signature = 'core:background:start
        {--queue-only : Start only the queue worker stack}
        {--scheduler-only : Start only the Laravel scheduler loop}
        {--horizon : Force Horizon instead of queue:work}
        {--queue-worker : Force queue:work even when Horizon would be selected automatically}
        {--connection= : Queue connection for queue:work}
        {--queue= : Queue names for queue:work}
        {--tries=1 : Max retry attempts for queue:work}
        {--timeout=0 : Timeout seconds for queue:work}
        {--stop-when-empty : Stop queue:work after the queue drains}
        {--dry-run : Print the planned artisan subprocesses without starting them}}';

    protected $description = 'Start the shared background stack (queue worker or Horizon, plus scheduler).';

    protected $aliases = [
        'project:jobs:start',
    ];

    /**
     * @var array<int, Process>
     */
    private array $runningProcesses = [];

    public function __construct(
        private readonly ProjectJobStackPlanner $planner,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if ((bool) $this->option('queue-only') && (bool) $this->option('scheduler-only')) {
            $this->error('Options --queue-only and --scheduler-only cannot be used together.');

            return self::FAILURE;
        }

        if ((bool) $this->option('horizon') && (bool) $this->option('queue-worker')) {
            $this->error('Options --horizon and --queue-worker cannot be used together.');

            return self::FAILURE;
        }

        $useHorizon = $this->shouldUseHorizon();

        if ($useHorizon && ! class_exists(Horizon::class)) {
            $this->error('Laravel Horizon is not installed in this project.');

            return self::FAILURE;
        }

        $plan = $this->planner->build(
            queueOnly: (bool) $this->option('queue-only'),
            schedulerOnly: (bool) $this->option('scheduler-only'),
            useHorizon: $useHorizon,
            connection: $this->stringOption('connection'),
            queue: $this->stringOption('queue'),
            tries: (int) $this->option('tries'),
            timeout: (int) $this->option('timeout'),
            stopWhenEmpty: (bool) $this->option('stop-when-empty'),
        );

        if ((bool) $this->option('dry-run')) {
            $this->renderDryRun($plan);

            return self::SUCCESS;
        }

        $this->trap([SIGINT, SIGTERM], function (): void {
            $this->warn('Stopping background stack...');
            $this->stopProcesses();
        });

        foreach ($plan as $definition) {
            $this->startProcess($definition['name'], $definition['artisan']);
        }

        $this->info('Background stack is running. Press Ctrl+C to stop.');

        return $this->waitForProcesses();
    }

    private function shouldUseHorizon(): bool
    {
        if ((bool) $this->option('queue-worker')) {
            return false;
        }

        if ((bool) $this->option('horizon')) {
            return true;
        }

        return (string) config('queue.default', 'database') === 'redis'
            && (bool) config('iam.web_monitoring.packages.horizon.enabled', true);
    }

    /**
     * @param  array<int, array{name: string, artisan: array<int, string>}>  $plan
     */
    private function renderDryRun(array $plan): void
    {
        $this->info('Planned background stack:');

        foreach ($plan as $definition) {
            $this->line(sprintf(
                ' - [%s] %s',
                $definition['name'],
                $this->formatProcessCommand($definition['artisan']),
            ));
        }
    }

    /**
     * @param  array<int, string>  $artisanCommand
     */
    private function startProcess(string $name, array $artisanCommand): void
    {
        $process = new Process($this->toPhpCommand($artisanCommand), base_path(), timeout: null);
        $process->setIdleTimeout(null);
        $process->start(function (string $type, string $buffer) use ($name): void {
            $lines = preg_split('/\r\n|\r|\n/', $buffer) ?: [];

            foreach ($lines as $line) {
                if ($line === '') {
                    continue;
                }

                $this->line(sprintf('[%s] %s', $name, $line));
            }
        });

        $this->line(sprintf('[%s] started: %s', $name, $this->formatProcessCommand($artisanCommand)));

        $this->runningProcesses[] = $process;
    }

    private function waitForProcesses(): int
    {
        while ($this->runningProcesses !== []) {
            foreach ($this->runningProcesses as $process) {
                if ($process->isRunning()) {
                    continue;
                }

                $exitCode = $process->getExitCode() ?? self::FAILURE;
                $this->stopProcesses($process);

                return $exitCode;
            }

            usleep(250000);
        }

        return self::SUCCESS;
    }

    private function stopProcesses(?Process $completedProcess = null): void
    {
        foreach ($this->runningProcesses as $process) {
            if ($completedProcess !== null && $process === $completedProcess) {
                continue;
            }

            if ($process->isRunning()) {
                $process->signal(SIGTERM);
                $process->stop(3);
            }
        }

        $this->runningProcesses = [];
    }

    /**
     * @param  array<int, string>  $artisanCommand
     * @return array<int, string>
     */
    private function toPhpCommand(array $artisanCommand): array
    {
        return [
            PHP_BINARY,
            base_path('artisan'),
            ...$artisanCommand,
        ];
    }

    /**
     * @param  array<int, string>  $artisanCommand
     */
    private function formatProcessCommand(array $artisanCommand): string
    {
        return implode(' ', $this->toPhpCommand($artisanCommand));
    }

    private function stringOption(string $name): ?string
    {
        $value = trim((string) $this->option($name));

        return $value === '' ? null : $value;
    }
}
