<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMKurikulumBatasSkData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumBatasSksMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumBatasSks;



final readonly class CreateMKurikulumBatasSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumBatasSksMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMKurikulumBatasSkData $data, ?string $actorId = null, array $forcedAttributes = []): MKurikulumBatasSks
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MKurikulumBatasSks {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}