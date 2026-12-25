<?php

namespace App\Modules\Akademik\Domain\Policies\Penilaian;

use Illuminate\Auth\Access\HandlesAuthorization;

use Illuminate\Contracts\Auth\Authenticatable;

final class PenilaianSummaryPolicy
{
    use HandlesAuthorization;

    public function before(Authenticatable $actor, string $ability): ?bool
    {
        return $this->isSystemActor($actor) ? true : null;
    }

    // <readmodel-block table=vw_summary_kelas_penilaian action=summaryKelas>
    public function summaryKelas(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>

    // <readmodel-block table=vw_ipk_historis_mahasiswa action=summaryIpkHistoris>
    public function summaryIpkHistoris(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>

    // <readmodel-block table=vw_resume_ipk_prodi action=summaryIpkProdi>
    public function summaryIpkProdi(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>
    // <readmodel-block table=vw_resume_ipk_prodi_angkatan action=summaryIpkProdiAngkatan>
    public function summaryIpkProdiAngkatan(Authenticatable $actor): bool
    {
        return $this->isActiveActor($actor);
    }
    // </readmodel-block>

    // <readmodel-block table=vw_resume_ip_semester action=resumeIpSemester>
    public function resumeIpSemester(Authenticatable $actor): bool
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
