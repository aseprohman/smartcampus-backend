<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeMetodeAssesmentData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeMetodeAssesmentMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodeAssesment;



final readonly class CreateObeMetodeAssesmentAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeMetodeAssesmentMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeMetodeAssesmentData $data, ?string $actorId = null, array $forcedAttributes = []): ObeMetodeAssesment
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeMetodeAssesment {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}