<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\BulkUpsertCpJadwalConfigMainItemData;
use App\Modules\Akademik\Application\Services\Jadwal\CpJadwalConfigMainMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class BulkUpsertCpJadwalConfigMainAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private CpJadwalConfigMainMutationService $service,
    ) {}

    /**
     * @param  array<int, BulkUpsertCpJadwalConfigMainItemData>  $rows
     */
    public function execute(
        array $rows,
    ): Collection {
        return $this->transactions->run(function () use ($rows): Collection {
            $records = new Collection;

            foreach ($rows as $row) {
                $model = CpJadwalConfigMain::query()
                    ->whereKey($row->id)
                    ->lockForUpdate()
                    ->first();

                if (! $model instanceof CpJadwalConfigMain) {
                    throw (new ModelNotFoundException)->setModel(CpJadwalConfigMain::class, [$row->id]);
                }

                $this->service->fill($model, $row->attributes);
                $model->saveOrFail();
                $records->push($model->refresh());
            }

            return $records;
        });
    }
}
