<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\CreateMJenisAktivitaData;
use App\Modules\Akademik\Application\Services\Aktivitas\MJenisAktivitasMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MJenisAktivitas;

final readonly class CreateMJenisAktivitasAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MJenisAktivitasMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(CreateMJenisAktivitaData $data, ?string $actorId = null, array $forcedAttributes = []): MJenisAktivitas
    {

        try {
            return $this->transactions->run(function () use ($data, $forcedAttributes): MJenisAktivitas {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
