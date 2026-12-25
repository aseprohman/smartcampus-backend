<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Dosen\CreateDosenMengajarData;
use App\Modules\Akademik\Application\Services\Dosen\DosenMengajarMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;



final readonly class CreateDosenMengajarAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenMengajarMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateDosenMengajarData $data, ?string $actorId = null, array $forcedAttributes = []): DosenMengajar
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): DosenMengajar {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}