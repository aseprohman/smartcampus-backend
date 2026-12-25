<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumJenis;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMKurikulumJenisAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MKurikulumJenis
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MKurikulumJenis {
            $query = MKurikulumJenis::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MKurikulumJenis) {
                throw (new ModelNotFoundException())->setModel(MKurikulumJenis::class, [$id]);
            }

            $model->delete();

            return $model->refresh();
        });
    }
}