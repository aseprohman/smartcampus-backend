<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Arr;

final class SentryStatusService
{
    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        return [
            'installed' => class_exists(\Sentry\Laravel\ServiceProvider::class),
            'enabled' => trim((string) config('iam.web_monitoring.packages.sentry.dsn')) !== '',
            'environment' => app()->environment(),
            'traces_sample_rate' => (float) config('iam.web_monitoring.packages.sentry.traces_sample_rate', 0.0),
            'profiles_sample_rate' => (float) config('iam.web_monitoring.packages.sentry.profiles_sample_rate', 0.0),
            'test_event_enabled' => (bool) config('iam.web_monitoring.packages.sentry.test_event_enabled', false),
            'last_local_error_summary' => $this->lastLocalErrorSummary(),
        ];
    }

    public function canSendTestEvent(): bool
    {
        return (bool) config('iam.web_monitoring.packages.sentry.test_event_enabled', false)
            && ! app()->isProduction()
            && class_exists('\Sentry\State\HubInterface');
    }

    public function sendTestEvent(): void
    {
        if (! $this->canSendTestEvent()) {
            abort(403);
        }

        \Sentry\captureMessage('IAM web monitoring test event');
    }

    private function lastLocalErrorSummary(): ?string
    {
        $logFiles = glob(storage_path('logs/laravel-*.log'));

        if (! is_array($logFiles) || $logFiles === []) {
            $logFiles = [storage_path('logs/laravel.log')];
        }

        rsort($logFiles);

        foreach ($logFiles as $file) {
            if (! is_file($file) || ! is_readable($file)) {
                continue;
            }

            $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            if (! is_array($lines) || $lines === []) {
                continue;
            }

            $summary = trim((string) Arr::last($lines));

            if ($summary !== '') {
                return mb_strimwidth($summary, 0, 220, '...');
            }
        }

        return null;
    }
}
