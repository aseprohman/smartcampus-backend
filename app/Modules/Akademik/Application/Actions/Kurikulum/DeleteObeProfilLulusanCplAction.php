<?php

namespace App\Modules\Akademik\Application\Actions\Kurikulum;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusanCpl;
use Illuminate\Database\Eloquent\ModelNotFoundException;


final readonly class DeleteObeProfilLulusanCplAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,

    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): ObeProfilLulusanCpl
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): ObeProfilLulusanCpl {
            $query = ObeProfilLulusanCpl::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof ObeProfilLulusanCpl) {
                throw (new ModelNotFoundException())->setModel(ObeProfilLulusanCpl::class, [$id]);
            }

            $model->deleteOrFail();

            return $model->refresh();
        });
    }
}