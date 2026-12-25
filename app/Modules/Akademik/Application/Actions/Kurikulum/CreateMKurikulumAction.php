<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Kurikulum\CreateMKurikulumData;
use App\Modules\Akademik\Application\Services\Kurikulum\MKurikulumMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;



final readonly class CreateMKurikulumAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MKurikulumMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMKurikulumData $data, ?string $actorId = null, array $forcedAttributes = []): MKurikulum
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MKurikulum {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}