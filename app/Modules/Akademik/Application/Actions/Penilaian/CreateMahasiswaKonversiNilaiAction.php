<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\CreateMahasiswaKonversiNilaiData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaKonversiNilaiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;



final readonly class CreateMahasiswaKonversiNilaiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKonversiNilaiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMahasiswaKonversiNilaiData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaKonversiNilai
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MahasiswaKonversiNilai {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}