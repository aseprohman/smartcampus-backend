<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final readonly class GetMahasiswaKonversiDetailQuery
{
    /**
     * @param array<string, mixed> $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = MahasiswaKonversi::with([
            'mahasiswa.prodi',
            'mahasiswa.hrBiodata',
            'ptAsal',
            'prodiAll',
            'mahasiswaAktivitas',
            'tahunAkademik',
        ])->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}
