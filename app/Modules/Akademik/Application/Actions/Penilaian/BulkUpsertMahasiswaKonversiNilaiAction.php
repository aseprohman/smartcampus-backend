<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Penilaian\BulkUpsertMahasiswaKonversiNilaiItemData;
use App\Modules\Akademik\Application\Services\Penilaian\MahasiswaKonversiNilaiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class BulkUpsertMahasiswaKonversiNilaiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private MahasiswaKonversiNilaiMutationService $service,
    ) {}

    /**
     * @param array<int, BulkUpsertMahasiswaKonversiNilaiItemData> $items
     * @param array<string, mixed> $sharedAttributes
     * @param array<string, mixed> $constraints
     */
    public function execute(
        array $items,
        ?string $actorId = null,
        array $sharedAttributes = [],
        array $constraints = [],
    ): Collection
    {
        return $this->transactions->run(function () use ($items, $actorId, $sharedAttributes, $constraints): Collection {
            $records = new Collection();

            foreach ($items as $item) {
                if ($item->id !== null && trim($item->id) !== '') {
                    $query = MahasiswaKonversiNilai::query()->where('id', $item->id);

                    foreach ($constraints as $column => $value) {
                        if ($value === null || $value === '') {
                            continue;
                        }

                        $query->where((string) $column, $value);
                    }

                    $model = $query->first();

                    if (! $model instanceof MahasiswaKonversiNilai) {
                        throw (new ModelNotFoundException())->setModel(MahasiswaKonversiNilai::class, [$item->id]);
                    }

                    $this->service->fill($model, array_merge($item->attributes, $sharedAttributes));

                } else {
                    $model = $this->service->makeFilled(array_merge($item->attributes, $sharedAttributes));


                }
                $model->saveOrFail();
                $records->push($model->refresh());
            }

            return $records;
        });
    }
}