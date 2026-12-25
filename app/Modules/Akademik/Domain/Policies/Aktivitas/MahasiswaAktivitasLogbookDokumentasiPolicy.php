<?php

// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Domain\Policies\Aktivitas;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class MahasiswaAktivitasLogbookDokumentasiPolicy
{
    use HandlesAuthorization;

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return $this->isSystemActor($actor) ? true : null;
    }
    public function viewAny(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function view(Authenticatable $actor, MahasiswaAktivitasLogbookDokumentasi $model): bool
    {
        return $this->isActiveActor($actor) && ! $this->isDeleted($model);
    }

    public function create(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }

    public function update(Authenticatable $actor, MahasiswaAktivitasLogbookDokumentasi $model): bool
    {
        return $this->canMutateModel($actor, $model);
    }

    public function delete(Authenticatable $actor, MahasiswaAktivitasLogbookDokumentasi $model): bool
    {
        return $this->canMutateModel($actor, $model)
            && ! $this->belongsToFeederSyncedActivity($model);
    }


    private function isSystemActor(Authenticatable $actor): bool
    {
        return data_get($actor, 'is_system') === true;
    }

    private function isActiveActor(Authenticatable $actor): bool
    {
        if (data_get($actor, 'deleted_at') !== null) {
            return false;
        }

        if (data_get($actor, 'locked_at') !== null) {
            return false;
        }

        $status = data_get($actor, 'status');

        return $status === null || strtolower(trim((string) $status)) === 'active';
    }

    private function isDeleted(mixed $model): bool
    {
        return data_get($model, 'deleted_at') !== null;
    }

    private function canMutateModel(Authenticatable $actor, mixed $model): bool
    {
        return $this->isActiveActor($actor)
            && ! $this->isDeleted($model)
            && ! $this->isSystemRecord($model);
    }

    private function isSystemRecord(mixed $model): bool
    {
        return data_get($model, 'is_system') === true;
    }

    private function belongsToFeederSyncedActivity(
        MahasiswaAktivitasLogbookDokumentasi $model,
    ): bool {
        $model->loadMissing(
            'mahasiswaAktivitasLogbook.mahasiswaAktivitasPersonel.mahasiswaAktivitas',
        );

        return trim((string) data_get(
            $model,
            'mahasiswaAktivitasLogbook.mahasiswaAktivitasPersonel.mahasiswaAktivitas.id_feeder',
        )) !== '';
    }
}
