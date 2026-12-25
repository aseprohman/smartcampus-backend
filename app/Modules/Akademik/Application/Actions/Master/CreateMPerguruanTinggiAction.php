<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateMPerguruanTinggiData;
use App\Modules\Akademik\Application\Services\Master\MPerguruanTinggiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;



final readonly class CreateMPerguruanTinggiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MPerguruanTinggiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMPerguruanTinggiData $data, ?string $actorId = null, array $forcedAttributes = []): MPerguruanTinggi
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MPerguruanTinggi {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}