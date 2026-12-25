<?php

namespace App\Modules\Akademik\Application\Actions\Aktivitas;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteMahasiswaAktivitasLaporanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaAktivitasLaporan
    {
        return $this->transactions->run(function () use ($id, $constraints): MahasiswaAktivitasLaporan {
            $query = MahasiswaAktivitasLaporan::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaAktivitasLaporan) {
                throw (new ModelNotFoundException)->setModel(MahasiswaAktivitasLaporan::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}
