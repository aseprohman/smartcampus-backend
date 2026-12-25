<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulSifat;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMMatkulSifatAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MMatkulSifat
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MMatkulSifat {
            $query = MMatkulSifat::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MMatkulSifat) {
                throw (new ModelNotFoundException())->setModel(MMatkulSifat::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}