<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMahasiswaNilaiMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaNilaiMatkul
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MahasiswaNilaiMatkul {
            $query = MahasiswaNilaiMatkul::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaNilaiMatkul) {
                throw (new ModelNotFoundException())->setModel(MahasiswaNilaiMatkul::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}