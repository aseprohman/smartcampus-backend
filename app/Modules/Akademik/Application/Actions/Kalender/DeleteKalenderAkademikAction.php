<?php

namespace App\Modules\Akademik\Application\Actions\Kalender;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;

final readonly class DeleteKalenderAkademikAction
{
    public function __construct(private TransactionManagerInterface $transactions) {}

    public function execute(string $id, ?string $actorId = null): KalenderAkademik
    {
        return $this->transactions->run(function () use ($id): KalenderAkademik {
            $model = KalenderAkademik::findOrFail($id);
            $model->delete();

            return $model;
        });
    }
}
