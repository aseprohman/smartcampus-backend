<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\KRS\CreateKrsMahasiswaData;
use App\Modules\Akademik\Application\Services\KRS\KrsMahasiswaMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;



final readonly class CreateKrsMahasiswaAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private KrsMahasiswaMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateKrsMahasiswaData $data, ?string $actorId = null, array $forcedAttributes = []): KrsMahasiswa
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): KrsMahasiswa {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}