<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\CreateDosenSetingSkData;
use App\Modules\Akademik\Application\Services\Dosen\DosenSetingSksMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;



final readonly class CreateDosenSetingSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenSetingSksMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateDosenSetingSkData $data, ?string $actorId = null, array $forcedAttributes = []): DosenSetingSks
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): DosenSetingSks {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}