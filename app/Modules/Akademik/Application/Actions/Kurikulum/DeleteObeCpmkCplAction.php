<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteObeCpmkCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): ObeCpmkCpl
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): ObeCpmkCpl {
            $query = ObeCpmkCpl::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof ObeCpmkCpl) {
                throw (new ModelNotFoundException())->setModel(ObeCpmkCpl::class, [$id]);
            }

            $model->deleteOrFail();

            return $model->refresh();
        });
    }
}