<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteKrsMahasiswaMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): KrsMahasiswaMatkul
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): KrsMahasiswaMatkul {
            $query = KrsMahasiswaMatkul::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof KrsMahasiswaMatkul) {
                throw (new ModelNotFoundException())->setModel(KrsMahasiswaMatkul::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}