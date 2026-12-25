<?php

namespace App\Modules\Akademik\Application\Actions\KRS;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\KRS\ChangeKrsStatusData;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\IAM\Application\Services\IamAuditLoggerService;
use Illuminate\Database\Eloquent\Model;

final readonly class ChangeKrsStatusAction
{
    public function __construct(private TransactionManagerInterface $transactions, private ?IamAuditLoggerService $audit = null) {}

    public function execute(Model $model, string $status, ChangeKrsStatusData $data, ?string $actorId = null): Model
    {
        $before = $model->only(['is_approve', 'status', 'keterangan', 'notes', 'tgl_approve']);
        $updated = $this->transactions->run(function () use ($data, $model, $status): Model {
            $approved = $status === 'approve';
            if ($model instanceof KrsMahasiswa) {
                $model->fill(['is_approve' => $approved, 'status' => $status, 'keterangan' => $data->notes, 'tgl_approve' => now()]);
            } elseif ($model instanceof KrsMahasiswaMatkul) {
                $model->fill(['is_approve' => $approved, 'notes' => $data->notes]);
            }
            $model->saveOrFail();
            return $model->refresh();
        });

        $this->audit?->log(
            action: 'akademik.krs.'.$status,
            actorId: $actorId,
            entityType: $model->getTable(),
            entityId: (string) $model->getKey(),
            before: $before,
            after: $updated->only(['is_approve', 'status', 'keterangan', 'notes', 'tgl_approve']),
            summary: 'Status KRS diubah menjadi '.$status,
        );
        return $updated;
    }
}
