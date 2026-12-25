<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMahasiswaAktivitaData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;

final readonly class CreateMahasiswaAktivitasAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMahasiswaAktivitaData $data, ?string $actorId = null, array $forcedAttributes = []): MahasiswaAktivitas
    {

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): MahasiswaAktivitas {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
