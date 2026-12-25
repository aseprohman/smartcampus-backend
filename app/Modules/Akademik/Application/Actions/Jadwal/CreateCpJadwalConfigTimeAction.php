<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateCpJadwalConfigTimeData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigTimeMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigTime;



final readonly class CreateCpJadwalConfigTimeAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigTimeMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateCpJadwalConfigTimeData $data, ?string $actorId = null, array $forcedAttributes = []): CpJadwalConfigTime
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): CpJadwalConfigTime {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}