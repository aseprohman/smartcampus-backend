<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitasPersonelData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasPersonelMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPersonel;

final readonly class CreateMahasiswaAktivitasPersonelAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasPersonelMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMahasiswaAktivitasPersonelData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaAktivitasPersonel
    {

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): MahasiswaAktivitasPersonel {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
