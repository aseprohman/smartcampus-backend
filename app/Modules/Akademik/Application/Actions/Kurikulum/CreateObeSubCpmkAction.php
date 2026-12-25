<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeSubCpmkData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeSubCpmkMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;



final readonly class CreateObeSubCpmkAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeSubCpmkMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeSubCpmkData $data, ?string $actorId = null, array $forcedAttributes = []): ObeSubCpmk
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeSubCpmk {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}