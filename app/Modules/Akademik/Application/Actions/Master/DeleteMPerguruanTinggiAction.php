<?php

namespace App\Modules\Akademik\Application\Actions\Master;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteMPerguruanTinggiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): MPerguruanTinggi
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): MPerguruanTinggi {
            $query = MPerguruanTinggi::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof MPerguruanTinggi) {
                throw (new ModelNotFoundException())->setModel(MPerguruanTinggi::class, [$id]);
            }

            $model->deleteOrFail();

            return $model->refresh();
        });
    }
}