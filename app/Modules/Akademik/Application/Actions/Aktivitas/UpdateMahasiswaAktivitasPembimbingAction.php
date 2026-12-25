<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasPembimbingData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasPembimbingMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMahasiswaAktivitasPembimbingAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasPembimbingMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaAktivitasPembimbingData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaAktivitasPembimbing {

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): MahasiswaAktivitasPembimbing {
                $query = MahasiswaAktivitasPembimbing::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaAktivitasPembimbing) {
                    throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasPembimbing::class, [$id]);
                }

                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }
}
