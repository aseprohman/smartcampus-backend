<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteProgramKuliahAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): ProgramKuliah
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): ProgramKuliah {
            $query = ProgramKuliah::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof ProgramKuliah) {
                throw (new ModelNotFoundException())->setModel(ProgramKuliah::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}