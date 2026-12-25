<?php

namespace App\Modules\Akademik\Domain\Policies\Kurikulum;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

final class KurikulumSummaryPolicy
{
    use HandlesAuthorization;

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return $this->isSystemActor($actor) ? true : null;
    }

    // <readmodel-block table=vw_summary_profil_lulusan action=summaryProfilLulusan>
    public function summaryProfilLulusan(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>

    // <readmodel-block table=vw_summary_profil_matkul action=summaryProfilMatkul>
    public function summaryProfilMatkul(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>

    // <readmodel-block table=vw_matrix_cpl_profil action=summaryMatrixCpl>
    public function summaryMatrixCpl(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>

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
}
