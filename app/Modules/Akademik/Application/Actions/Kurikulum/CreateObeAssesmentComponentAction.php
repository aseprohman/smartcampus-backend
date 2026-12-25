<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeAssesmentComponentData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeAssesmentComponentMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeAssesmentComponent;



final readonly class CreateObeAssesmentComponentAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeAssesmentComponentMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeAssesmentComponentData $data, ?string $actorId = null, array $forcedAttributes = []): ObeAssesmentComponent
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeAssesmentComponent {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}