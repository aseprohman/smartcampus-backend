<?php

namespace App\Modules\Akademik\Application\Queries\Jadwal;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class GetJadwalKelasWidgetQuery
{
    private const COLUMNS = [
        'jadwal_id',
        'tahun_akademik',
        'prodi_id',
        'prodi',
        'kode_prodi',
        'kelas_program',
        'kelas',
        'kode_matkul',
        'mata_kuliah',
        'singkatan_matkul',
        'hari',
        'hari_id',
        'jam',
        'jam_start',
        'jam_end',
        'ruangan',
        'ruangan_id',
        'dosen',
        'sks',
        'kapasitas',
        'kuota_program',
        'periode_mulai',
        'periode_selesai',
        'status',
    ];

    /**
     * @param  array{id_tahun_akademik:int,id_prodi:int|null,id_prodi_kelas:int|null,id_hari:int|null,id_matkul:int|null,kelas:string|null,id_dosen:int|null,is_online:int|null}  $filters
     * @return array{filters:array<string,mixed>,summary:array<string,int>,columns:list<string>,rows:array<int,array<string,mixed>>,events:array<int,array<string,mixed>>}
     */
    public function execute(array $filters, ?array $allowedScheduleIds = null): array
    {
        $idTahunAkademik = (int) $filters['id_tahun_akademik'];
        $idProdi = $filters['id_prodi'] ?? null;
        $idProdiKelas = $filters['id_prodi_kelas'] ?? null;
        $idHari = $filters['id_hari'] ?? null;
        $idMatkul = $filters['id_matkul'] ?? null;
        $kelas = $filters['kelas'] ?? null;
        $idDosen = $filters['id_dosen'] ?? null;
        $isOnline = $filters['is_online'] ?? null;

        $rows = $this->getRows(
            $idTahunAkademik,
            $idProdi,
            $idProdiKelas,
            $idHari,
            $idMatkul,
            $kelas,
            $idDosen,
            $isOnline,
            $allowedScheduleIds,
        );
        $events = array_map(fn (object $row): array => $this->mapEvent($row), $rows);
        $tableRows = array_map(fn (object $row): array => $this->mapTableRow($row), $rows);

        return [
            'filters' => [
                'id_tahun_akademik' => $idTahunAkademik,
                'id_prodi' => $idProdi,
                'id_prodi_kelas' => $idProdiKelas,
                'id_hari' => $idHari,
                'id_matkul' => $idMatkul,
                'kelas' => $kelas,
                'id_dosen' => $idDosen,
                'is_online' => $isOnline,
            ],
            'summary' => $this->summary($rows),
            'columns' => self::COLUMNS,
            'rows' => $tableRows,
            'events' => $events,
        ];
    }

    /**
     * @return array<int, object>
     */
    private function getRows(
        int $idTahunAkademik,
        ?int $idProdi,
        ?int $idProdiKelas,
        ?int $idHari,
        ?int $idMatkul,
        ?string $kelas,
        ?int $idDosen,
        ?int $isOnline,
        ?array $allowedScheduleIds = null,
    ): array {
        if ($allowedScheduleIds === []) {
            return [];
        }

        $allowedScheduleIds = $allowedScheduleIds === null
            ? null
            : array_values(array_unique(array_map('intval', $allowedScheduleIds)));
        if ($allowedScheduleIds !== null) {
            sort($allowedScheduleIds);
        }
        $scopeSql = $allowedScheduleIds === null
            ? ''
            : ' AND jkm.id IN ('.implode(', ', array_fill(0, count($allowedScheduleIds), '?')).')';
        $sql = <<<'SQL'
            SELECT
                jkm.id AS jadwal_id,
                jkm.id_tahun_akademik,
                jkm.id_prodi AS prodi_id,
                COALESCE(mp.prodi, '-') AS prodi,
                COALESCE(mp.kode, '-') AS prodi_kode,
                COALESCE(mpk.kelas, jkm.kelas, '-') AS kelas_program,
                COALESCE(jkm.kelas, '-') AS kelas_label,
                CASE
                    WHEN mta.tahun_1 IS NOT NULL AND mta.tahun_2 IS NOT NULL
                        THEN CONCAT(mta.tahun_1, '/', mta.tahun_2, ' ', INITCAP(mta.jenis::text))
                    ELSE '-'
                END AS tahun_akademik,
                COALESCE(mm.kode, '-') AS kode_matkul,
                COALESCE(mm.nama_matkul_ind, mm.nama_matkul_eng, '-') AS nama_matkul,
                COALESCE(mm.singkatan_matkul_ind, mm.singkatan_matkul_eng, '-') AS singkatan_matkul,
                COALESCE(mh.hari, '-') AS hari,
                jkm.id_hari AS hari_id,
                mh.nomor_hari AS nomor_hari,
                jkm.jam_start AS jam_start,
                jkm.jam_end AS jam_end,
                CASE
                    WHEN jkm.jam_start IS NOT NULL AND jkm.jam_end IS NOT NULL
                        THEN CONCAT(TO_CHAR(jkm.jam_start, 'HH24:MI'), ' - ', TO_CHAR(jkm.jam_end, 'HH24:MI'))
                    WHEN jkm.jam_start IS NOT NULL
                        THEN TO_CHAR(jkm.jam_start, 'HH24:MI')
                    ELSE '-'
                END AS rentang_jam,
                COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(mr.kode, ''), CASE WHEN mr.nama_ruangan IS NOT NULL THEN ' - ' ELSE '' END, COALESCE(mr.nama_ruangan, ''))), ''),
                    '-'
                ) AS ruangan,
                jkm.id_ruangan AS ruangan_id,
                COALESCE(dosen_map.dosen_nama, '-') AS dosen_pengajar,
                jkm.sks AS sks,
                jkm.kapasitas AS kapasitas,
                jkm.is_online AS is_online,
                jkm.is_final AS is_final,
                jkm.is_validasi AS is_validasi,
                jkm.tgl_mulai AS tgl_mulai,
                jkm.tgl_akhir AS tgl_akhir,
                COALESCE(jkm.css_class, '-') AS css_class,
                COALESCE(pk.quotas, jkm.kapasitas) AS kuota_program
            FROM public.jadwal_kelas_matkul jkm
            LEFT JOIN public.m_prodi mp ON mp.id = jkm.id_prodi
            LEFT JOIN public.m_prodi_kelas mpk ON mpk.id = jkm.id_prodi_kelas
            LEFT JOIN public.m_tahun_akademik mta ON mta.id = jkm.id_tahun_akademik
            LEFT JOIN public.m_matkul mm ON mm.id = jkm.id_matkul
            LEFT JOIN public.m_hari mh ON mh.id = jkm.id_hari
            LEFT JOIN public.m_ruangan mr ON mr.id = jkm.id_ruangan
            LEFT JOIN public.program_kuliah pk ON pk.id = jkm.id_program_kuliah
            LEFT JOIN LATERAL (
                SELECT STRING_AGG(dosen_names.nama_lengkap, ', ' ORDER BY dosen_names.nama_lengkap) AS dosen_nama
                FROM (
                    SELECT DISTINCT hb.nama_lengkap
                    FROM public.jadwal_kelas_dosen jkd
                    JOIN public.dosen_staff ds ON ds.id = jkd.id_dosen
                    JOIN public.hr_biodata hb ON hb.id = ds.id_hr_biodata
                    WHERE jkd.id_jadwal_kelas_matkul = jkm.id
                      AND jkd.deleted_at IS NULL
                      AND hb.nama_lengkap IS NOT NULL

                    UNION

                    SELECT DISTINCT hb.nama_lengkap
                    FROM UNNEST(
                        ARRAY_REMOVE(STRING_TO_ARRAY(COALESCE(jkm.id_dosen, ''), ','), '')
                    ) AS feeder_ids(feeder_id)
                    JOIN public.dosen_staff ds ON ds.id_feeder = TRIM(feeder_ids.feeder_id)
                    JOIN public.hr_biodata hb ON hb.id = ds.id_hr_biodata
                    WHERE TRIM(feeder_ids.feeder_id) <> ''
                      AND hb.nama_lengkap IS NOT NULL
                ) dosen_names
            ) dosen_map ON TRUE
            WHERE jkm.deleted_at IS NULL
              AND jkm.id_tahun_akademik = ?
              AND (CAST(? AS integer) IS NULL OR jkm.id_prodi = CAST(? AS integer))
              AND (CAST(? AS integer) IS NULL OR jkm.id_prodi_kelas = CAST(? AS integer))
              AND (CAST(? AS integer) IS NULL OR jkm.id_hari = CAST(? AS integer))
              AND (CAST(? AS integer) IS NULL OR jkm.id_matkul = CAST(? AS integer))
              AND (CAST(? AS text) IS NULL OR LOWER(TRIM(jkm.kelas)) = LOWER(CAST(? AS text)))
              AND (
                  CAST(? AS integer) IS NULL
                  OR EXISTS (
                      SELECT 1
                      FROM public.jadwal_kelas_dosen jkd_filter
                      WHERE jkd_filter.id_jadwal_kelas_matkul = jkm.id
                        AND jkd_filter.id_dosen = CAST(? AS integer)
                        AND jkd_filter.deleted_at IS NULL
                  )
              )
              AND (CAST(? AS integer) IS NULL OR jkm.is_online = (CAST(? AS integer) = 1))
              /* STUDENT_SCHEDULE_SCOPE */
            ORDER BY COALESCE(mh.nomor_hari, 999), jkm.jam_start NULLS LAST, mm.nama_matkul_ind NULLS LAST, jkm.id
            SQL;
        $bindings = [
            $idTahunAkademik,
            $idProdi,
            $idProdi,
            $idProdiKelas,
            $idProdiKelas,
            $idHari,
            $idHari,
            $idMatkul,
            $idMatkul,
            $kelas,
            $kelas,
            $idDosen,
            $idDosen,
            $isOnline,
            $isOnline,
        ];

        if ($allowedScheduleIds !== null) {
            array_push($bindings, ...$allowedScheduleIds);
        }

        return DB::select(str_replace('/* STUDENT_SCHEDULE_SCOPE */', $scopeSql, $sql), $bindings);
    }

    private function mapEvent(object $row): array
    {
        [$start, $end] = $this->resolveEventRange($row);
        $lecturers = $this->splitLecturers($row->dosen_pengajar ?? null);

        return [
            'id' => (string) $row->jadwal_id,
            'title' => $this->eventTitle($row),
            'start' => $start,
            'end' => $end,
            'allDay' => false,
            'resource' => [
                'jadwal_id' => $row->jadwal_id,
                'tahun_akademik_id' => $row->id_tahun_akademik,
                'tahun_akademik' => $row->tahun_akademik,
                'prodi_id' => $row->prodi_id,
                'prodi' => $row->prodi,
                'kode_prodi' => $row->prodi_kode,
                'kelas_program' => $row->kelas_program,
                'kelas' => $row->kelas_label,
                'kode_matkul' => $row->kode_matkul,
                'mata_kuliah' => $row->nama_matkul,
                'singkatan_matkul' => $row->singkatan_matkul,
                'hari' => $row->hari,
                'hari_id' => $row->hari_id,
                'nomor_hari' => $row->nomor_hari,
                'jam' => $row->rentang_jam,
                'jam_start' => $this->formatTime($row->jam_start ?? null),
                'jam_end' => $this->formatTime($row->jam_end ?? null),
                'ruangan' => $row->ruangan,
                'ruangan_id' => $row->ruangan_id,
                'dosen' => $lecturers,
                'sks' => $row->sks,
                'kapasitas' => $row->kapasitas,
                'kuota_program' => $row->kuota_program,
                'periode_mulai' => $this->formatDate($row->tgl_mulai ?? null),
                'periode_selesai' => $this->formatDate($row->tgl_akhir ?? null),
                'css_class' => $row->css_class,
                'status' => [
                    'final' => $this->toBool($row->is_final ?? null),
                    'validasi' => $this->toBool($row->is_validasi ?? null),
                    'online' => $this->toBool($row->is_online ?? null),
                ],
            ],
        ];
    }

    private function mapTableRow(object $row): array
    {
        return [
            'jadwal_id' => $row->jadwal_id,
            'tahun_akademik' => $row->tahun_akademik,
            'prodi_id' => $row->prodi_id,
            'prodi' => $row->prodi,
            'kode_prodi' => $row->prodi_kode,
            'kelas_program' => $row->kelas_program,
            'kelas' => $row->kelas_label,
            'kode_matkul' => $row->kode_matkul,
            'mata_kuliah' => $row->nama_matkul,
            'singkatan_matkul' => $row->singkatan_matkul,
            'hari' => $row->hari,
            'hari_id' => $row->hari_id,
            'jam' => $row->rentang_jam,
            'jam_start' => $this->formatTime($row->jam_start ?? null),
            'jam_end' => $this->formatTime($row->jam_end ?? null),
            'ruangan' => $row->ruangan,
            'ruangan_id' => $row->ruangan_id,
            'dosen' => $this->splitLecturers($row->dosen_pengajar ?? null),
            'sks' => $row->sks,
            'kapasitas' => $row->kapasitas,
            'kuota_program' => $row->kuota_program,
            'periode_mulai' => $this->formatDate($row->tgl_mulai ?? null),
            'periode_selesai' => $this->formatDate($row->tgl_akhir ?? null),
            'status' => [
                'final' => $this->toBool($row->is_final ?? null),
                'validasi' => $this->toBool($row->is_validasi ?? null),
                'online' => $this->toBool($row->is_online ?? null),
            ],
        ];
    }

    /**
     * @return array{0:string|null,1:string|null}
     */
    private function resolveEventRange(object $row): array
    {
        $anchor = $this->formatDate($row->tgl_mulai ?? null);
        $startTime = $this->formatTime($row->jam_start ?? null);
        $endTime = $this->formatTime($row->jam_end ?? null);
        $dayNumber = $this->normalizeDayNumber($row->nomor_hari ?? $row->hari_id ?? null);

        if ($anchor === null || $startTime === null || $dayNumber === null) {
            return [null, null];
        }

        $eventDate = CarbonImmutable::parse($anchor)
            ->startOfWeek()
            ->addDays($dayNumber - 1);

        $start = CarbonImmutable::parse($eventDate->toDateString().' '.$startTime);
        $end = $endTime !== null
            ? CarbonImmutable::parse($eventDate->toDateString().' '.$endTime)
            : $start->addMinutes(50);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return [$start->toIso8601String(), $end->toIso8601String()];
    }

    private function eventTitle(object $row): string
    {
        $subject = trim((string) ($row->singkatan_matkul !== '-' ? $row->singkatan_matkul : $row->nama_matkul));
        $class = trim((string) $row->kelas_label);

        if ($class === '' || $class === '-') {
            return $subject;
        }

        return $subject.' - '.$class;
    }

    private function normalizeDayNumber(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $dayNumber = (int) $value;

        if ($dayNumber < 1 || $dayNumber > 7) {
            return null;
        }

        return $dayNumber;
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->toDateString();
    }

    private function formatTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $value)->format('H:i:s');
    }

    /**
     * @return list<string>
     */
    private function splitLecturers(mixed $value): array
    {
        if ($value === null || trim((string) $value) === '' || trim((string) $value) === '-') {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (string $name): string => trim($name), explode(',', (string) $value)),
            static fn (string $name): bool => $name !== '',
        ));
    }

    /**
     * @param  array<int, object>  $rows
     * @return array<string,int>
     */
    private function summary(array $rows): array
    {
        $ruanganIds = [];
        $matkulCodes = [];
        $lecturers = [];
        $online = 0;
        $offline = 0;

        foreach ($rows as $row) {
            if ($row->ruangan_id !== null) {
                $ruanganIds[(string) $row->ruangan_id] = true;
            }

            if ($row->kode_matkul !== null && $row->kode_matkul !== '-') {
                $matkulCodes[(string) $row->kode_matkul] = true;
            }

            foreach ($this->splitLecturers($row->dosen_pengajar ?? null) as $lecturer) {
                $lecturers[$lecturer] = true;
            }

            if ($this->toBool($row->is_online ?? null)) {
                $online++;
            } else {
                $offline++;
            }
        }

        return [
            'total_jadwal' => count($rows),
            'total_ruangan' => count($ruanganIds),
            'total_matkul' => count($matkulCodes),
            'total_dosen_mengajar' => count($lecturers),
            'total_kelas_online' => $online,
            'total_kelas_offline' => $offline,
        ];
    }

    private function toBool(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
