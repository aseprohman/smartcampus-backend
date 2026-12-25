<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteDosenPenugasanAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): DosenPenugasan
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): DosenPenugasan {
            $query = DosenPenugasan::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof DosenPenugasan) {
                throw (new ModelNotFoundException())->setModel(DosenPenugasan::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}