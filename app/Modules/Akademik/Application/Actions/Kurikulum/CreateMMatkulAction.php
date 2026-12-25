<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMMatkulData;
use App\Modules\Akademik\Application\Services\Kurikulum\MMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;



final readonly class CreateMMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMMatkulData $data, ?string $actorId = null, array $forcedAttributes = []): MMatkul
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MMatkul {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}