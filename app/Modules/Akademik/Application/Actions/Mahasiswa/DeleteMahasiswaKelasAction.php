<?php

namespace App\Modules\Akademik\Application\Actions\Mahasiswa;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Mahasiswa\MahasiswaKelas;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteMahasiswaKelasAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaKelas
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MahasiswaKelas {
            $query = MahasiswaKelas::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaKelas) {
                throw (new ModelNotFoundException())->setModel(MahasiswaKelas::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}