<?php

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteJadwalKelasMatkulRealisasiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): JadwalKelasMatkulRealisasi
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): JadwalKelasMatkulRealisasi {
            $query = JadwalKelasMatkulRealisasi::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof JadwalKelasMatkulRealisasi) {
                throw (new ModelNotFoundException())->setModel(JadwalKelasMatkulRealisasi::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}