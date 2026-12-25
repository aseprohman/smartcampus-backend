<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMKurikulumJeniData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumJenisMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumJenis;



final readonly class CreateMKurikulumJenisAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumJenisMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMKurikulumJeniData $data, ?string $actorId = null, array $forcedAttributes = []): MKurikulumJenis
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MKurikulumJenis {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}