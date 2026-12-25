<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeRpData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeRpsMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRps;



final readonly class CreateObeRpsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeRpsMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeRpData $data, ?string $actorId = null, array $forcedAttributes = []): ObeRps
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeRps {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}