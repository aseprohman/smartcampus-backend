<?php

namespace App\Modules\Akademik\Application\Actions\Perwalian;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteDosenPerwalianAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): DosenPerwalian
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): DosenPerwalian {
            $query = DosenPerwalian::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof DosenPerwalian) {
                throw (new ModelNotFoundException())->setModel(DosenPerwalian::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}