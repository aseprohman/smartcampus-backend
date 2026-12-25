<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Master\CreateProgramKuliahData;
use App\Modules\Akademik\Application\Services\Master\ProgramKuliahMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;



final readonly class CreateProgramKuliahAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private ProgramKuliahMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateProgramKuliahData $data, ?string $actorId = null, array $forcedAttributes = []): ProgramKuliah
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): ProgramKuliah {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}