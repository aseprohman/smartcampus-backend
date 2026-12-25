<?php

namespace App\Modules\Akademik\Application\Services\SelfService;

use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class EffectiveLecturerAdvisoryService
{
    /** @return Collection<int, int> */
    public function assignmentIds(int $lecturerId, int $academicPeriodId): Collection
    {
        return $this->effectiveAssignments($academicPeriodId)
            ->where('advisory.id_dosen', $lecturerId)
            ->pluck('advisory.id')
            ->map(static fn (mixed $id): int => (int) $id);
    }

    public function assignment(int $lecturerId, int $studentId, int $academicPeriodId): ?object
    {
        return $this->effectiveAssignments($academicPeriodId)
            ->where('advisory.id_dosen', $lecturerId)
            ->where('advisory.id_mahasiswa', $studentId)
            ->first(['advisory.id', 'advisory.id_tahun_akademik']);
    }

    public function scopeStudyPlans(Builder $plans, int $lecturerId): Builder
    {
        return $plans->whereExists(static function (QueryBuilder $assignment) use ($lecturerId): void {
            $assignment
                ->selectRaw('1')
                ->from('dosen_perwalian as advisory')
                ->whereColumn('advisory.id_mahasiswa', 'krs_mahasiswa.id_mahasiswa')
                ->where('advisory.id_dosen', $lecturerId)
                ->whereNull('advisory.deleted_at')
                ->where(static fn (QueryBuilder $eligible) => $eligible
                    ->whereNull('advisory.id_tahun_akademik')
                    ->orWhereColumn('advisory.id_tahun_akademik', '<=', 'krs_mahasiswa.id_tahun_akademik'))
                ->whereNotExists(static fn (QueryBuilder $newer) => $newer
                    ->selectRaw('1')
                    ->from('dosen_perwalian as newer_advisory')
                    ->whereColumn('newer_advisory.id_mahasiswa', 'advisory.id_mahasiswa')
                    ->whereNull('newer_advisory.deleted_at')
                    ->where(static fn (QueryBuilder $eligibleNewer) => $eligibleNewer
                        ->whereNull('newer_advisory.id_tahun_akademik')
                        ->orWhereColumn('newer_advisory.id_tahun_akademik', '<=', 'krs_mahasiswa.id_tahun_akademik'))
                    ->whereRaw('(COALESCE(newer_advisory.id_tahun_akademik, 0), newer_advisory.id) > (COALESCE(advisory.id_tahun_akademik, 0), advisory.id)'));
        });
    }

    private function effectiveAssignments(int $academicPeriodId): QueryBuilder
    {
        return DB::table('dosen_perwalian as advisory')
            ->whereNull('advisory.deleted_at')
            ->where(static fn (QueryBuilder $eligible) => $eligible
                ->whereNull('advisory.id_tahun_akademik')
                ->orWhere('advisory.id_tahun_akademik', '<=', $academicPeriodId))
            ->whereNotExists(static fn (QueryBuilder $newer) => $newer
                ->selectRaw('1')
                ->from('dosen_perwalian as newer_advisory')
                ->whereColumn('newer_advisory.id_mahasiswa', 'advisory.id_mahasiswa')
                ->whereNull('newer_advisory.deleted_at')
                ->where(static fn (QueryBuilder $eligibleNewer) => $eligibleNewer
                    ->whereNull('newer_advisory.id_tahun_akademik')
                    ->orWhere('newer_advisory.id_tahun_akademik', '<=', $academicPeriodId))
                ->whereRaw('(COALESCE(newer_advisory.id_tahun_akademik, 0), newer_advisory.id) > (COALESCE(advisory.id_tahun_akademik, 0), advisory.id)'));
    }
}
