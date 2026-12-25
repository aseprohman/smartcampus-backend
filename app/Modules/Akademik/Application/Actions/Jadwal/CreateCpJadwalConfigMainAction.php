<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateCpJadwalConfigMainData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigMainMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;



final readonly class CreateCpJadwalConfigMainAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigMainMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateCpJadwalConfigMainData $data, ?string $actorId = null, array $forcedAttributes = []): CpJadwalConfigMain
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): CpJadwalConfigMain {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}