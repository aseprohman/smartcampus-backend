<?php

namespace App\Modules\Akademik\Application\Actions\Dosen;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteDosenSetingSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): DosenSetingSks
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): DosenSetingSks {
            $query = DosenSetingSks::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof DosenSetingSks) {
                throw (new ModelNotFoundException())->setModel(DosenSetingSks::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}