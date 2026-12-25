<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeKategoriData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeKategoriMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeKategori;



final readonly class CreateObeKategoriAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeKategoriMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeKategoriData $data, ?string $actorId = null, array $forcedAttributes = []): ObeKategori
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeKategori {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}