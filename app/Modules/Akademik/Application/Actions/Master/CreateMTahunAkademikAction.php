<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateMTahunAkademikData;
use App\Modules\Akademik\Application\Services\Master\MTahunAkademikMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;



final readonly class CreateMTahunAkademikAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MTahunAkademikMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMTahunAkademikData $data, ?string $actorId = null, array $forcedAttributes = []): MTahunAkademik
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MTahunAkademik {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}