<?php
// Generated baseline; customized by backend-builder. Reconcile before regeneration.

namespace App\Modules\Akademik\Application\Actions\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\CreateJadwalKelasMatkulRealisasiData;
use App\Modules\Akademik\Application\Services\Jadwal\JadwalKelasMatkulRealisasiMutationService;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;



final readonly class CreateJadwalKelasMatkulRealisasiAction
{
    public function __construct(
        private TransactionManagerInterface $transactions,
        private JadwalKelasMatkulRealisasiMutationService $service,

    ) {}

    /**
     * @param array<string, mixed> $forcedAttributes
     */
    public function execute(CreateJadwalKelasMatkulRealisasiData $data, ?string $actorId = null, array $forcedAttributes = []): JadwalKelasMatkulRealisasi
    {

        try {
            return $this->transactions->run(function () use ($data, $actorId, $forcedAttributes): JadwalKelasMatkulRealisasi {

                $attributes = array_merge($data->attributes, $forcedAttributes);
                $jadwalKelasMatkulId = $attributes['id_jadwal_kelas_matkul'] ?? null;
                unset($attributes['id_jadwal_kelas_matkul']);

                if (($attributes['id_jadwal_kelas_matkul_planning'] ?? null) === null && $jadwalKelasMatkulId !== null) {
                    $planning = DB::table('jadwal_kelas_matkul_planning')
                        ->where('id_jadwal_kelas_matkul', $jadwalKelasMatkulId)
                        ->whereNull('deleted_at')
                        ->when(
                            isset($attributes['tanggal']),
                            fn ($query) => $query->whereDate('tanggal', $attributes['tanggal']),
                        )
                        ->orderBy('jadwal_ke')
                        ->first();

                    if ($planning === null) {
                        throw ValidationException::withMessages([
                            'tanggal' => 'Planning pertemuan untuk jadwal dan tanggal tersebut belum tersedia.',
                        ]);
                    }

                    $attributes['id_jadwal_kelas_matkul_planning'] = $planning->id;
                }

                $model = $this->service->makeFilled($attributes);

                $model->saveOrFail();

                return $model->refresh();
            });
        } catch (\Throwable $throwable) {

            throw $throwable;
        }
    }

}
