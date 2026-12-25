<?php

namespace App\Modules\Akademik\Application\Services\Jadwal;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

final class JadwalGeneratorService
{
    private const GENERATOR_OPTIONS = [
        'allow_partial' => true
        //'priority' => 'SEMESTER_ASC',
    ];

    /**
     * @return array<string, mixed>
     */
    public function prepareConfig(?string $requestId = null): array
    {
        return $this->post('/akademik/jadwal/prepare-config', [], $requestId);
    }

    /**
     * @param  array{id_program_kuliah: int, id_tahun_akademik: int}  $payload
     * @return array<string, mixed>
     */
    public function prepareProgramKuliah(
        array $payload,
        ?string $requestId = null,
    ): array {
        return $this->post('/akademik/jadwal/prepare-program-kuliah', $payload, $requestId);
    }

    /**
     * @param  array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool}  $payload
     * @return array<string, mixed>
     */
    public function generateJadwal(
        array $payload,
        ?string $requestId = null,
    ): array {
        return $this->post('/akademik/jadwal/commit', $this->withGeneratorOptions($payload), $requestId);
    }

    /**
     * @param  array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool}  $payload
     * @return array<string, mixed>
     */
    public function previewJadwal(
        array $payload,
        ?string $requestId = null,
    ): array {
        return $this->post('/akademik/jadwal/estimate', $this->withGeneratorOptions($payload), $requestId);
    }

    /**
     * @param  array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool}  $payload
     * @return array{id_program_kuliah: array<int, int>, id_tahun_akademik: int, replace_existing: bool, allow_partial: bool, priority: string}
     */
    private function withGeneratorOptions(array $payload): array
    {
        return array_merge($payload, self::GENERATOR_OPTIONS);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function post(string $path, array $payload, ?string $requestId): array
    {
        $baseUrl = rtrim((string) config('python.base_url'), '/');
        $timeout = max((int) config('jadwal.generator.timeout', 3600), 1);
        $connectTimeout = max((int) config('jadwal.generator.connect_timeout', 10), 1);
        $retryTimes = max((int) config('jadwal.generator.retry_times', 1), 0);
        $retrySleep = max((int) config('jadwal.generator.retry_sleep_ms', 1000), 0);

        try {
            $pendingRequest = Http::acceptJson()
                ->asJson()
                ->connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->retry($retryTimes, $retrySleep, throw: false);

            if (filled($requestId)) {
                $pendingRequest = $pendingRequest->withHeader('X-Request-Id', $requestId);
            }

            $response = $pendingRequest->post($baseUrl.$path, $payload);
        } catch (Throwable $throwable) {
            throw $this->serviceUnavailable($throwable);
        }

        return $this->responseData($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function responseData(Response $response): array
    {
        $data = $this->decodeJsonResponse($response);

        if ($response->successful()) {
            return $data;
        }

        if (in_array($response->status(), [409, 422], true)) {
            throw $this->upstreamClientException($response->status(), $data);
        }

        throw $this->serviceUnavailable();
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonResponse(Response $response): array
    {
        try {
            $data = $response->json();
        } catch (Throwable $throwable) {
            throw $this->serviceUnavailable($throwable);
        }

        if (! is_array($data)) {
            throw $this->serviceUnavailable();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upstreamClientException(int $status, array $data): ApiException
    {
        $detail = $data['detail'] ?? [];

        return new ApiException(
            $this->upstreamErrorMessage($detail),
            $status,
            $status === 422
                ? ErrorCode::VALIDATION_ERROR->value
                : ErrorCode::BUSINESS_RULE_VIOLATION->value,
            is_array($detail) ? $detail : ['detail' => $detail],
        );
    }

    private function upstreamErrorMessage(mixed $detail): string
    {
        if (is_array($detail)) {
            $message = $detail['message'] ?? null;

            return is_string($message) && filled($message)
                ? $message
                : 'Schedule generation failed.';
        }

        return is_string($detail) && filled($detail)
            ? $detail
            : 'Schedule generation failed.';
    }

    private function serviceUnavailable(?Throwable $previous = null): ApiException
    {
        return new ApiException(
            'Schedule generator service is unavailable.',
            503,
            ErrorCode::SERVICE_UNAVAILABLE->value,
            previous: $previous,
        );
    }
}
