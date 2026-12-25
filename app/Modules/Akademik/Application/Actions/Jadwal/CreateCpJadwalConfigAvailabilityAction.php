<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateCpJadwalConfigAvailabilityData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigAvailabilityMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigAvailability;



final readonly class CreateCpJadwalConfigAvailabilityAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigAvailabilityMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateCpJadwalConfigAvailabilityData $data, ?string $actorId = null, array $forcedAttributes = []): CpJadwalConfigAvailability
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): CpJadwalConfigAvailability {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}