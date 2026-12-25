<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateJadwalKelasDosenData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasDosenMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;



final readonly class CreateJadwalKelasDosenAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private JadwalKelasDosenMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateJadwalKelasDosenData $data, ?string $actorId = null, array $forcedAttributes = []): JadwalKelasDosen
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): JadwalKelasDosen {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}