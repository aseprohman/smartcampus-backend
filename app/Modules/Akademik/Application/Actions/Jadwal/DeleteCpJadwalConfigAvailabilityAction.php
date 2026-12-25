<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigAvailability;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteCpJadwalConfigAvailabilityAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): CpJadwalConfigAvailability
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): CpJadwalConfigAvailability {
            $query = CpJadwalConfigAvailability::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof CpJadwalConfigAvailability) {
                throw (new ModelNotFoundException())->setModel(CpJadwalConfigAvailability::class, [$id]);
            }

            $model->deleteOrFail();

            return $model->refresh();
        });
    }
}