<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\BulkUpsertRoutesPermissionItemData;
use App\Modules\IAM\Application\Services\IamRoutesPermissionsMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final readonly class BulkUpsertIamRoutesPermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRoutesPermissionsMutationService $service,
    ) {}

    /**
     * @param array<int, BulkUpsertRoutesPermissionItemData> $items
     * @param array<string, mixed> $sharedAttributes
     * @param array<string, mixed> $constraints
     */
    public function execute(
        array $items,
        ?string $actorId = null,
        array $sharedAttributes = [],
        array $constraints = [],
    ): Collection
    {
        return $this->transactions->run(function () use ($items, $actorId, $sharedAttributes, $constraints): Collection {
            $records = new Collection();

            foreach ($items as $item) {
                if ($item->id !== null && trim($item->id) !== '') {
                    $query = IamRoutesPermissions::query()->where('id', $item->id);

                    foreach ($constraints as $column => $value) {
                        if ($value === null || $value === '') {
                            continue;
                        }

                        $query->where((string) $column, $value);
                    }

                    $model = $query->first();

                    if (! $model instanceof IamRoutesPermissions) {
                        throw (new ModelNotFoundException())->setModel(IamRoutesPermissions::class, [$item->id]);
                    }

                    $this->service->fill($model, array_merge($item->attributes, $sharedAttributes));

                } else {
                    $model = $this->service->makeFilled(array_merge($item->attributes, $sharedAttributes));


                }
                $model->saveOrFail();
                $records->push($model->refresh());
            }

            return $records;
        });
    }
}