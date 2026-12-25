<?php

namespace App\Modules\Akademik\Application\Services\Jadwal;

use App\Core\Application\Exceptions\ApiException;
use App\Core\Shared\Enums\ErrorCode;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

final class JadwalGenerationTrackerService
{
    /**
     * @return array<string, mixed>
     */
    public function create(string $jobId, string $actorId): array
    {
        return $this->store($jobId, [
            'job_id' => $jobId,
            'actor_id' => $actorId,
            'status' => 'QUEUED',
            'result' => null,
            'error' => null,
            'created_at' => Carbon::now()->toIso8601String(),
            'started_at' => null,
            'finished_at' => null,
        ]);
    }

    public function markRunning(string $jobId): void
    {
        $this->update($jobId, [
            'status' => 'RUNNING',
            'started_at' => Carbon::now()->toIso8601String(),
        ]);
    }

    /** @param  array<string, mixed>  $result */
    public function markSucceeded(string $jobId, array $result): void
    {
        $this->update($jobId, [
            'status' => 'SUCCEEDED',
            'result' => $result,
            'error' => null,
            'finished_at' => Carbon::now()->toIso8601String(),
        ]);
    }

    /** @param  array<string, mixed>  $errors */
    public function markFailed(
        string $jobId,
        string $message,
        int $httpStatus,
        string $errorCode,
        array $errors = [],
    ): void {
        $this->update($jobId, [
            'status' => 'FAILED',
            'result' => null,
            'error' => [
                'message' => $message,
                'http_status' => $httpStatus,
                'code' => $errorCode,
                'errors' => $errors,
            ],
            'finished_at' => Carbon::now()->toIso8601String(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function findForActor(string $jobId, string $actorId): array
    {
        $state = $this->repository()->get($this->key($jobId));

        if (! is_array($state) || ! hash_equals((string) ($state['actor_id'] ?? ''), $actorId)) {
            throw new ApiException(
                'Schedule generation job not found.',
                404,
                ErrorCode::NOT_FOUND->value,
            );
        }

        return $this->publicState($state);
    }

    /** @param  array<string, mixed>  $changes */
    private function update(string $jobId, array $changes): void
    {
        $state = $this->repository()->get($this->key($jobId));

        if (! is_array($state)) {
            return;
        }

        $this->store($jobId, array_merge($state, $changes));
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function store(string $jobId, array $state): array
    {
        $state['updated_at'] = Carbon::now()->toIso8601String();
        $this->repository()->put($this->key($jobId), $state, $this->ttlSeconds());

        return $this->publicState($state);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function publicState(array $state): array
    {
        unset($state['actor_id']);

        return $state;
    }

    private function repository(): Repository
    {
        return Cache::store((string) config('jadwal.generator.job_store', 'redis'));
    }

    private function key(string $jobId): string
    {
        return 'akademik:jadwal:generation:'.$jobId;
    }

    private function ttlSeconds(): int
    {
        return max((int) config('jadwal.generator.result_ttl_seconds', 3600), 60);
    }
}
