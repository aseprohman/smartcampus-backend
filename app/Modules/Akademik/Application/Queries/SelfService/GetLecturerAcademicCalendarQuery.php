<?php

namespace App\Modules\Akademik\Application\Queries\SelfService;

use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use Illuminate\Pagination\LengthAwarePaginator;

final class GetLecturerAcademicCalendarQuery
{
    public function records(?int $academicPeriodId, int $page = 1, int $perPage = 100): LengthAwarePaginator
    {
        return KalenderAkademik::query()
            ->where('id_tahun_akademik', $academicPeriodId ?? 0)
            ->whereHas('agendaAkademik', static fn ($query) => $query->where('is_active', true))
            ->with(['tahunAkademik', 'agendaAkademik.kategoriAgenda', 'fileDokumen'])
            ->orderBy('periode_start')
            ->paginate(
                perPage: min(max($perPage, 1), (int) config('core.api.max_per_page', 100)),
                columns: ['*'], pageName: 'page', page: max($page, 1),
            );
    }
}
