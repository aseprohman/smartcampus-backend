<?php

namespace App\Modules\Akademik\Application\Actions\Penilaian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMahasiswaKonversiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MahasiswaKonversi
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MahasiswaKonversi {
            $query = MahasiswaKonversi::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MahasiswaKonversi) {
                throw (new ModelNotFoundException())->setModel(MahasiswaKonversi::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}