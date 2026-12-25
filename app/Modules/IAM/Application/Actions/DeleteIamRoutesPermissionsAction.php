<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class DeleteIamRoutesPermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
    ) {}

    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, ?string $actorId = null, array $constraints = []): IamRoutesPermissions
    {
        return $this->transactions->run(function () use ($id, $actorId, $constraints): IamRoutesPermissions {
            $query = IamRoutesPermissions::query()->where('id', $id);

            foreach ($constraints as $column => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $query->where((string) $column, $value);
            }

            $model = $query->first();

            if (! $model instanceof IamRoutesPermissions) {
                throw (new ModelNotFoundException())->setModel(IamRoutesPermissions::class, [$id]);
            }

            $model->deleteOrFail();

            return $model;
        });
    }
}
