<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMMatkulSifatData;
use App\Modules\Akademik\Application\Services\Kurikulum\MMatkulSifatMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulSifat;



final readonly class CreateMMatkulSifatAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MMatkulSifatMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMMatkulSifatData $data, ?string $actorId = null, array $forcedAttributes = []): MMatkulSifat
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MMatkulSifat {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}