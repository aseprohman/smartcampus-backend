<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasPersonelData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasPersonelMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPersonel;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMahasiswaAktivitasPersonelAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasPersonelMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaAktivitasPersonelData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaAktivitasPersonel {

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): MahasiswaAktivitasPersonel {
                $query = MahasiswaAktivitasPersonel::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaAktivitasPersonel) {
                    throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasPersonel::class, [$id]);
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
