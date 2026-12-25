<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\CreateMahasiswaKonversiData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaKonversiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;



final readonly class CreateMahasiswaKonversiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKonversiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateMahasiswaKonversiData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaKonversi
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MahasiswaKonversi {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}