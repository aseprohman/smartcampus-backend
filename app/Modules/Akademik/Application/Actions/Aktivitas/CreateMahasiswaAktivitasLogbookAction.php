<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitasLogbookData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasLogbookMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;

final readonly class CreateMahasiswaAktivitasLogbookAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasLogbookMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMahasiswaAktivitasLogbookData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaAktivitasLogbook
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): MahasiswaAktivitasLogbook {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->created_by = $actorId;
                $model->saveOrFail();

                return $model->refresh()
                    ->load('mahasiswaAktivitasPersonel.mahasiswa.hrBiodata')
                    ->loadCount('dokumentasi');
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
