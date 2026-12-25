<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateJadwalKelasMatkulData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;

final readonly class CreateJadwalKelasMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private JadwalKelasMatkulMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateJadwalKelasMatkulData $data, ?string $actorId = null, array $forcedAttributes = []): JadwalKelasMatkul
    {

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): JadwalKelasMatkul {
                $attributes = array_merge($data->attributes, $forcedAttributes);
                $model = $this->service->makeFilled($attributes);

                $model->saveOrFail();

                if ($data->dosenIds !== null) {
                    $this->service->syncDosen($model, $data->dosenIds);
                }

                return $model->refresh()->load('jadwalKelasDosen');
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
