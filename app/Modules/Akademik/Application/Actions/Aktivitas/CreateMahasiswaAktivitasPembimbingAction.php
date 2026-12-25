<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitasPembimbingData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasPembimbingMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;

final readonly class CreateMahasiswaAktivitasPembimbingAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasPembimbingMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMahasiswaAktivitasPembimbingData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaAktivitasPembimbing
    {

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): MahasiswaAktivitasPembimbing {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
