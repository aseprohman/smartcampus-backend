<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeCplData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeCplMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpl;



final readonly class CreateObeCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeCplMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeCplData $data, ?string $actorId = null, array $forcedAttributes = []): ObeCpl
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeCpl {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}