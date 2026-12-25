<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeRpsPertemuanData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeRpsPertemuanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;



final readonly class CreateObeRpsPertemuanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeRpsPertemuanMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeRpsPertemuanData $data, ?string $actorId = null, array $forcedAttributes = []): ObeRpsPertemuan
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeRpsPertemuan {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                if ($data->cpmkSubcpmkMode !== null && $data->cpmkSubcpmkIds !== null) {
                    $this->service->syncCpmkSubcpmk(
                        $model,
                        $data->cpmkSubcpmkMode,
                        $data->cpmkSubcpmkIds,
                    );
                }

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}
