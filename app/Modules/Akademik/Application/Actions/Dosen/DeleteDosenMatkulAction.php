<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteDosenMatkulAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): DosenMatkul
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): DosenMatkul {
            $query = DosenMatkul::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof DosenMatkul) {
                throw (new ModelNotFoundException())->setModel(DosenMatkul::class, [$id]);
            }

            $model->deleteOrFail();

            return $model->refresh();
        });
    }
}