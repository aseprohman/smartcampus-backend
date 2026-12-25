<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class UptimeKumaStatusService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        if (! $this->enabled()) {
            return [
                'enabled' => false,
                'ok' => false,
                'summary' => 'Uptime Kuma integration is disabled.',
                'source' => null,
                'last_checked_at' => null,
                'monitors' => [],
                'incidents' => [],
                'error' => null,
            ];
        }

        return Cache::remember(
            'iam:web-monitoring:uptime-kuma:summary',
            (int) config('iam.web_monitoring.packages.uptime_kuma.cache_ttl_seconds', 60),
            fn (): array => $this->fetch()
        );
    }

    private function enabled(): bool
    {
        return (bool) config('iam.web_monitoring.packages.uptime_kuma.enabled', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function fetch(): array
    {
        $apiUrl = trim((string) config('iam.web_monitoring.packages.uptime_kuma.api_url'));
        $publicUrl = trim((string) config('iam.web_monitoring.packages.uptime_kuma.public_status_url'));
        $token = trim((string) config('iam.web_monitoring.packages.uptime_kuma.api_token'));
        $checkedAt = now()->toIso8601String();

        try {
            if ($apiUrl !== '') {
                $response = Http::timeout(5)
                    ->acceptJson()
                    ->when($token !== '', fn ($request) => $request->withToken($token))
                    ->get($apiUrl);

                $payload = $response->json();

                return [
                    'enabled' => true,
                    'ok' => $response->successful(),
                    'summary' => $response->successful()
                        ? 'Uptime Kuma API responded successfully.'
                        : 'Uptime Kuma API returned an error response.',
                    'source' => 'api',
                    'last_checked_at' => $checkedAt,
                    'monitors' => is_array(data_get($payload, 'monitors')) ? data_get($payload, 'monitors') : [],
                    'incidents' => is_array(data_get($payload, 'incidents')) ? data_get($payload, 'incidents') : [],
                    'error' => $response->successful() ? null : sprintf('HTTP %s', $response->status()),
                ];
            }

            if ($publicUrl !== '') {
                $response = Http::timeout(5)->get($publicUrl);
                $title = null;

                if (preg_match('/<title>(.*?)<\/title>/is', (string) $response->body(), $matches) === 1) {
                    $title = trim(strip_tags((string) ($matches[1] ?? '')));
                }

                return [
                    'enabled' => true,
                    'ok' => $response->successful(),
                    'summary' => $response->successful()
                        ? ($title !== null && $title !== '' ? $title : 'Uptime Kuma public status page is reachable.')
                        : 'Uptime Kuma public status page could not be reached.',
                    'source' => 'public_status',
                    'last_checked_at' => $checkedAt,
                    'monitors' => [],
                    'incidents' => [],
                    'error' => $response->successful() ? null : sprintf('HTTP %s', $response->status()),
                ];
            }
        } catch (\Throwable $exception) {
            return [
                'enabled' => true,
                'ok' => false,
                'summary' => 'Uptime Kuma check failed.',
                'source' => $apiUrl !== '' ? 'api' : ($publicUrl !== '' ? 'public_status' : null),
                'last_checked_at' => $checkedAt,
                'monitors' => [],
                'incidents' => [],
                'error' => $exception->getMessage(),
            ];
        }

        return [
            'enabled' => true,
            'ok' => false,
            'summary' => 'Uptime Kuma is enabled but no endpoint is configured.',
            'source' => null,
            'last_checked_at' => $checkedAt,
            'monitors' => [],
            'incidents' => [],
            'error' => 'Missing endpoint configuration.',
        ];
    }
}
