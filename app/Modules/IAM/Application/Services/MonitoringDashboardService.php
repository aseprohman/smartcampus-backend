<?php

namespace App\Modules\IAM\Application\Services;

final class MonitoringDashboardService
{
    public function __construct(
        private readonly UptimeKumaStatusService $uptimeKuma,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $uptimeSummary = $this->uptimeKuma->summary();

        return [
            'environment' => app()->environment(),
            'is_production' => app()->isProduction(),
            'queue_connection' => (string) config('queue.default'),
            'cache_driver' => (string) config('cache.default'),
            'cards' => [
                'horizon' => [
                    'label' => 'Horizon',
                    'enabled' => $this->horizonEnabled(),
                    'installed' => class_exists(\Laravel\Horizon\Horizon::class),
                    'path' => $this->monitoringPath('horizon'),
                    'url' => $this->monitoringUrl('horizon'),
                    'summary' => $this->horizonEnabled()
                        ? 'Queue dashboard is available for internal web monitoring.'
                        : 'Horizon dashboard is disabled.',
                ],
                'pulse' => [
                    'label' => 'Pulse',
                    'enabled' => $this->pulseEnabled(),
                    'installed' => class_exists(\Laravel\Pulse\Pulse::class),
                    'path' => $this->monitoringPath('pulse'),
                    'url' => $this->monitoringUrl('pulse'),
                    'summary' => $this->pulseEnabled()
                        ? 'Application metrics dashboard is available.'
                        : 'Pulse dashboard is disabled.',
                ],
                'sentry' => [
                    'label' => 'Sentry',
                    'enabled' => $this->sentryEnabled(),
                    'installed' => class_exists(\Sentry\Laravel\ServiceProvider::class),
                    'path' => 'iam/admin/sentry',
                    'url' => route('iam.web.admin.sentry'),
                    'summary' => $this->sentryEnabled()
                        ? 'Error tracking is configured for this environment.'
                        : 'Sentry DSN is not configured.',
                ],
                'uptime_kuma' => [
                    'label' => 'Uptime Kuma',
                    'enabled' => $uptimeSummary['enabled'],
                    'installed' => true,
                    'path' => 'iam/admin/uptime',
                    'url' => route('iam.web.admin.uptime'),
                    'summary' => (string) $uptimeSummary['summary'],
                ],
            ],
        ];
    }

    public function horizonEnabled(): bool
    {
        return (bool) config('iam.web_monitoring.packages.horizon.enabled', true);
    }

    public function pulseEnabled(): bool
    {
        return (bool) config('iam.web_monitoring.packages.pulse.enabled', true);
    }

    public function sentryEnabled(): bool
    {
        return trim((string) config('iam.web_monitoring.packages.sentry.dsn')) !== '';
    }

    public function monitoringPath(string $package): string
    {
        return trim((string) config(sprintf('iam.web_monitoring.packages.%s.path', $package), $package), '/');
    }

    public function monitoringUrl(string $package): ?string
    {
        if (! $this->packageEnabled($package)) {
            return null;
        }

        return url('/'.$this->monitoringPath($package));
    }

    private function packageEnabled(string $package): bool
    {
        return match ($package) {
            'horizon' => $this->horizonEnabled(),
            'pulse' => $this->pulseEnabled(),
            default => false,
        };
    }
}
