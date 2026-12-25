<?php

namespace App\Modules\IAM\Application\Actions;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\IAM\Application\DTO\CreateRoutesPermissionData;
use App\Modules\IAM\Application\Services\IamRoutesPermissionsMutationService;
use App\Modules\IAM\Infrastructure\Eloquent\IamRoutesPermissions;


final readonly class CreateIamRoutesPermissionsAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private IamRoutesPermissionsMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateRoutesPermissionData $data, ?string $actorId = null, array $forcedAttributes = []): IamRoutesPermissions
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): IamRoutesPermissions {

                $model = $this->service->makeFilled(array_merge($data->attributes, $forcedAttributes));

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}