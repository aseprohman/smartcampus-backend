<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\CreateMahasiswaNilaiMatkulData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaNilaiMatkulMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;



final readonly class CreateMahasiswaNilaiMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaNilaiMatkulMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMahasiswaNilaiMatkulData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaNilaiMatkul
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MahasiswaNilaiMatkul {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}