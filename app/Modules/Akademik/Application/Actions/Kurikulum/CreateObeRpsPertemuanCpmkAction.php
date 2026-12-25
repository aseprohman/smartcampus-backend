<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeRpsPertemuanCpmkData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeRpsPertemuanCpmkMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuanCpmk;



final readonly class CreateObeRpsPertemuanCpmkAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeRpsPertemuanCpmkMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeRpsPertemuanCpmkData $data, ?string $actorId = null, array $forcedAttributes = []): ObeRpsPertemuanCpmk
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeRpsPertemuanCpmk {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}