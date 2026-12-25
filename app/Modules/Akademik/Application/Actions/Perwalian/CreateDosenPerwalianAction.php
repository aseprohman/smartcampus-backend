<?php

namespace App\Modules\Akademik\Application\Actions\Perwalian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Perwalian\CreateDosenPerwalianData;
use App\Modules\Akademik\Application\Services\Perwalian\DosenPerwalianMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;



final readonly class CreateDosenPerwalianAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private DosenPerwalianMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateDosenPerwalianData $data, ?string $actorId = null, array $forcedAttributes = []): DosenPerwalian
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): DosenPerwalian {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}