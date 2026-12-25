<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitaData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMahasiswaAktivitasAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaAktivitaData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaAktivitas {

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): MahasiswaAktivitas {
                $query = MahasiswaAktivitas::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaAktivitas) {
                    throw (new ModelNotFoundException)->setModel(MahasiswaAktivitas::class, [$id]);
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
