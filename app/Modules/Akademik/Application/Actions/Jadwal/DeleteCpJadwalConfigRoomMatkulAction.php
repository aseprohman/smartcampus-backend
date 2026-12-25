<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigRoomMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteCpJadwalConfigRoomMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): CpJadwalConfigRoomMatkul
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): CpJadwalConfigRoomMatkul {
            $query = CpJadwalConfigRoomMatkul::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof CpJadwalConfigRoomMatkul) {
                throw (new ModelNotFoundException())->setModel(CpJadwalConfigRoomMatkul::class, [$id]);
            }

            $model->deleteOrFail();

            return $model->refresh();
        });
    }
}