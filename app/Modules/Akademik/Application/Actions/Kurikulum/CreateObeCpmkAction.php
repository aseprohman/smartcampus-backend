<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeCpmkData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeCpmkMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;



final readonly class CreateObeCpmkAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeCpmkMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeCpmkData $data, ?string $actorId = null, array $forcedAttributes = []): ObeCpmk
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeCpmk {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}