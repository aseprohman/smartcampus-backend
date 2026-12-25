<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumBatasSks;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMKurikulumBatasSksAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MKurikulumBatasSks
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MKurikulumBatasSks {
            $query = MKurikulumBatasSks::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MKurikulumBatasSks) {
                throw (new ModelNotFoundException())->setModel(MKurikulumBatasSks::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}