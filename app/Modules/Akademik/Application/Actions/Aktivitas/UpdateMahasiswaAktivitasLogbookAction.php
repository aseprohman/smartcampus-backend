<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Aktivitas\UpdateMahasiswaAktivitasLogbookData;
use App\Modules\Akademik\Application\Services\Aktivitas\MahasiswaAktivitasLogbookMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class UpdateMahasiswaAktivitasLogbookAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaAktivitasLogbookMutationService $service,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $forcedAttributes
     */
    public function execute(
        string $id,
        UpdateMahasiswaAktivitasLogbookData $data,
        ?string $actorId = null,
        array $constraints = [],
        array $forcedAttributes = []
    ): MahasiswaAktivitasLogbook {

        try {
            return $this->transactions->run(function () use ($id, $data, $constraints, $forcedAttributes): MahasiswaAktivitasLogbook {
                $query = MahasiswaAktivitasLogbook::query()->where('id', $id);

                foreach ($constraints as $column => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }

                    $query->where((string) $column, $value);
                }

                $model = $query->first();

                if (! $model instanceof MahasiswaAktivitasLogbook) {
                    throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasLogbook::class, [$id]);
                }

                $this->service->fill($model, array_merge($data->attributes, $forcedAttributes));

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
