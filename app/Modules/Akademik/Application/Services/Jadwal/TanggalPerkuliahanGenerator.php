<?php

namespace App\Modules\Akademik\Application\Services\Jadwal;

use App\Core\Domain\Contracts\TransactionManagerInterface;
use App\Modules\Akademik\Application\DTO\Jadwal\GenerateTanggalPerkuliahanData;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class TanggalPerkuliahanGenerator
{
    public function __construct(private TransactionManagerInterface $transactions) {}

    /** @return array{schedules: int, meetings: int, planning_upserted: int, realisasi_upserted: int, skipped_holidays: int} */
    public function generate(GenerateTanggalPerkuliahanData $filter): array
    {
        $schedules = $this->schedules($filter);

        if ($schedules->isEmpty()) {
            throw ValidationException::withMessages([
                'filter' => 'Tidak ada jadwal kelas mata kuliah yang sesuai filter.',
            ]);
        }

        $holidayDates = DB::table('m_tgl_libur')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->pluck('tanggal')
            ->mapWithKeys(static fn (mixed $date): array => [CarbonImmutable::parse($date)->format('Y-m-d') => true])
            ->all();
        $examMeetingNumbers = $this->examMeetingNumbers();

        $rows = [];
        $skippedHolidays = 0;

        foreach ($schedules as $schedule) {
            [$meetingRows, $skipped] = $this->datesForSchedule($schedule, $holidayDates, $examMeetingNumbers);
            array_push($rows, ...$meetingRows);
            $skippedHolidays += $skipped;
        }

        $this->transactions->run(function () use ($rows): void {
            foreach ($rows as $row) {
                $planningMatch = [
                    'id_jadwal_kelas_matkul' => $row['id_jadwal_kelas_matkul'],
                    'jadwal_ke' => $row['jadwal_ke'],
                    'deleted_at' => null,
                ];
                $planningValues = [
                    'tanggal' => $row['tanggal'],
                    'id_matkul' => $row['id_matkul'],
                    'sks' => $row['sks'],
                    'id_ruangan' => $row['id_ruangan'],
                    'jam_start' => $row['jam_start'],
                    'jam_end' => $row['jam_end'],
                    'is_approved' => false,
                    'is_uts' => $row['is_uts'],
                    'is_uas' => $row['is_uas'],
                    'updated_at' => now(),
                ];
                DB::table('jadwal_kelas_matkul_planning')->updateOrInsert(
                    $planningMatch,
                    [...$planningValues, 'created_at' => now()],
                );
                $planningId = DB::table('jadwal_kelas_matkul_planning')
                    ->where($planningMatch)
                    ->value('id');

                DB::table('jadwal_kelas_matkul_realisasi')->updateOrInsert(
                    ['id_jadwal_kelas_matkul_planning' => $planningId, 'deleted_at' => null],
                    [
                        'tanggal' => $row['tanggal'],
                        'id_matkul' => $row['id_matkul'],
                        'sks' => $row['sks'],
                        'id_ruangan' => $row['id_ruangan'],
                        'jam_start' => $row['jam_start'],
                        'jam_end' => $row['jam_end'],
                        'is_uts' => $row['is_uts'],
                        'is_uas' => $row['is_uas'],
                        'is_online' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        });

        return [
            'schedules' => $schedules->count(),
            'meetings' => count($rows),
            'planning_upserted' => count($rows),
            'realisasi_upserted' => count($rows),
            'skipped_holidays' => $skippedHolidays,
        ];
    }

    /** @return Collection<int, JadwalKelasMatkul> */
    private function schedules(GenerateTanggalPerkuliahanData $filter): Collection
    {
        return JadwalKelasMatkul::query()
            ->with([
                'hari:id,hari,nomor_hari',
                'tahunAkademik:id,start_date',
            ])
            ->when($filter->jadwalId !== null, fn ($query) => $query->whereKey($filter->jadwalId))
            ->when($filter->prodiId !== null, fn ($query) => $query->where('id_prodi', $filter->prodiId))
            ->when($filter->tahunAkademikId !== null, fn ($query) => $query->where('id_tahun_akademik', $filter->tahunAkademikId))
            ->when($filter->prodiKelasId !== null, fn ($query) => $query->where('id_prodi_kelas', $filter->prodiKelasId))
            ->whereNotNull('id_hari')
            ->orderBy('id')
            ->get()
            ->filter(fn (JadwalKelasMatkul $schedule): bool => $this->canGenerate($schedule))
            ->values();
    }

    /**
     * @param  array<string, bool>  $holidayDates
     * @param  array{uts: int|null, uas: int|null}  $examMeetingNumbers
     * @return array{0: list<array<string, bool|int|string|null>>, 1: int}
     */
    private function datesForSchedule(
        JadwalKelasMatkul $schedule,
        array $holidayDates,
        array $examMeetingNumbers,
    ): array {
        $isoWeekday = $this->isoWeekday($schedule);
        $date = CarbonImmutable::parse($this->startDate($schedule))->startOfDay();
        while ($date->dayOfWeekIso !== $isoWeekday) {
            $date = $date->addDay();
        }

        $meetingCount = $this->meetingCount($schedule);
        $meetingNumber = 1;
        $skipped = 0;
        $rows = [];

        while ($meetingNumber <= $meetingCount) {
            $formattedDate = $date->format('Y-m-d');

            if (isset($holidayDates[$formattedDate])) {
                $skipped++;
            } else {
                $rows[] = [
                    'id_jadwal_kelas_matkul' => (int) $schedule->getKey(),
                    'jadwal_ke' => $meetingNumber,
                    'tanggal' => $formattedDate,
                    'id_matkul' => $schedule->id_matkul,
                    'sks' => $schedule->sks,
                    'id_ruangan' => $schedule->id_ruangan,
                    'jam_start' => $schedule->jam_start,
                    'jam_end' => $schedule->jam_end,
                    'is_uts' => $examMeetingNumbers['uts'] === $meetingNumber,
                    'is_uas' => $examMeetingNumbers['uas'] === $meetingNumber,
                ];
                $meetingNumber++;
            }

            $date = $date->addWeek();
        }

        return [$rows, $skipped];
    }

    /** @return array{uts: int|null, uas: int|null} */
    private function examMeetingNumbers(): array
    {
        $values = DB::table('system_config_params')
            ->whereIn('config_key', ['pertemuan_uts', 'pertemuan_uas'])
            ->where('is_active', true)
            ->pluck('config_value', 'config_key');

        return [
            'uts' => $this->positiveMeetingNumber($values->get('pertemuan_uts')),
            'uas' => $this->positiveMeetingNumber($values->get('pertemuan_uas')),
        ];
    }

    private function positiveMeetingNumber(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $meetingNumber = (int) $value;

        return $meetingNumber > 0 ? $meetingNumber : null;
    }

    private function canGenerate(JadwalKelasMatkul $schedule): bool
    {
        return $this->startDate($schedule) !== null && $this->meetingCount($schedule) > 0;
    }

    private function startDate(JadwalKelasMatkul $schedule): DateTimeInterface|string|null
    {
        return $schedule->tahunAkademik?->start_date ?? $schedule->tgl_mulai;
    }

    private function meetingCount(JadwalKelasMatkul $schedule): int
    {
        return (int) ($schedule->jml_pertemuan ?? 0);
    }

    private function isoWeekday(JadwalKelasMatkul $schedule): int
    {
        $number = (int) ($schedule->hari?->nomor_hari ?? 0);
        if ($number >= 1 && $number <= 7) {
            return $number;
        }

        $byName = [
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            "jum'at" => 5,
            'sabtu' => 6,
            'minggu' => 7,
        ];
        $name = mb_strtolower(trim((string) $schedule->hari?->hari));

        if (isset($byName[$name])) {
            return $byName[$name];
        }

        throw ValidationException::withMessages([
            'id_hari' => "Hari pada jadwal {$schedule->getKey()} tidak valid.",
        ]);
    }
}
