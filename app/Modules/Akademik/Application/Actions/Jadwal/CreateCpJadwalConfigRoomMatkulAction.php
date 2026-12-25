<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateCpJadwalConfigRoomMatkulData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigRoomMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigRoomMatkul;



final readonly class CreateCpJadwalConfigRoomMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigRoomMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateCpJadwalConfigRoomMatkulData $data, ?string $actorId = null, array $forcedAttributes = []): CpJadwalConfigRoomMatkul
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): CpJadwalConfigRoomMatkul {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}