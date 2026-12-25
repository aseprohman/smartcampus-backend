<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\CreateDosenPenugasanData;
use App\Modules\Akademik\Application\Services\Dosen\DosenPenugasanMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;



final readonly class CreateDosenPenugasanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenPenugasanMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateDosenPenugasanData $data, ?string $actorId = null, array $forcedAttributes = []): DosenPenugasan
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): DosenPenugasan {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}