<?php

namespace App\Modules\Akademik\Application\Queries\Aktivitas;

use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use Illuminate\Database\Eloquent\Model;

final readonly class GetMahasiswaAktivitasLogbookDetailQuery
{
    /**
     * @param  array<string, mixed>  $constraints
     */
    public function execute(string $id, array $constraints = []): ?Model
    {
        $query = MahasiswaAktivitasLogbook::query()
            ->with([
                'mahasiswaAktivitasPersonel.mahasiswa.hrBiodata',
                'dokumentasi.file',
            ])
            ->withCount('dokumentasi')
            ->where('id', trim($id));

        foreach ($constraints as $column => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->where((string) $column, $value);
        }

        return $query->first();
    }
}
