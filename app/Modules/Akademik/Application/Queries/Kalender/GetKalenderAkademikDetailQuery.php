<?php

namespace App\Modules\Akademik\Application\Queries\Kalender;

use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;

final readonly class GetKalenderAkademikDetailQuery
{
    public function execute(string $id): ?KalenderAkademik
    {
        return KalenderAkademik::with(['tahunAkademik', 'agendaAkademik.kategoriAgenda', 'fileDokumen'])->find($id);
    }
}
