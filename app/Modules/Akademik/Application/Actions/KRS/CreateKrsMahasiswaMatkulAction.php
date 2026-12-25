<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\KRS\CreateKrsMahasiswaMatkulData;
use App\Modules\Akademik\Application\Services\KRS\KrsMahasiswaMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;



final readonly class CreateKrsMahasiswaMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private KrsMahasiswaMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateKrsMahasiswaMatkulData $data, ?string $actorId = null, array $forcedAttributes = []): KrsMahasiswaMatkul
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): KrsMahasiswaMatkul {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}