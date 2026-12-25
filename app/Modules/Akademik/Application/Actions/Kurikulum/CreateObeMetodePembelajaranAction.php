<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateObeMetodePembelajaranData;
use App\Modules\Akademik\Application\Services\Kurikulum\ObeMetodePembelajaranMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodePembelajaran;



final readonly class CreateObeMetodePembelajaranAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ObeMetodePembelajaranMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateObeMetodePembelajaranData $data, ?string $actorId = null, array $forcedAttributes = []): ObeMetodePembelajaran
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ObeMetodePembelajaran {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}