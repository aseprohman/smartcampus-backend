<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\CreateStudiTranskripNilaiData;
use App\Modules\Akademik\Application\Services\Penilaian\StudiTranskripNilaiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskripNilai;



final readonly class CreateStudiTranskripNilaiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private StudiTranskripNilaiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateStudiTranskripNilaiData $data, ?string $actorId = null, array $forcedAttributes = []): StudiTranskripNilai
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): StudiTranskripNilai {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}