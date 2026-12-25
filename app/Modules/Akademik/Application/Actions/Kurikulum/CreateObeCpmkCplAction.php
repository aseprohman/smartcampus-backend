<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeCpmkCplData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeCpmkCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;



final readonly class CreateObeCpmkCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeCpmkCplMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeCpmkCplData $data, ?string $actorId = null, array $forcedAttributes = []): ObeCpmkCpl
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeCpmkCpl {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}