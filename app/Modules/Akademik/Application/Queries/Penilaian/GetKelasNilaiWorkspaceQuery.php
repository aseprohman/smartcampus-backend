<?php

namespace App\Modules\Akademik\Application\Queries\Penilaian;

use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwSummaryKelasPenilaian;
use Illuminate\Support\Facades\DB;

final readonly class GetKelasNilaiWorkspaceQuery
{
    /**
     * @return array<string, mixed>|null
     */
    public function execute(int $jadwalKelasMatkulId): ?array
    {
        $kelas = VwSummaryKelasPenilaian::query()
            ->where('id_jadwal_kelas_matkul', $jadwalKelasMatkulId)
            ->first();

        if (! $kelas instanceof VwSummaryKelasPenilaian) {
            return null;
        }

        $dosenPengajar = DB::table('dosen_mengajar as dm')
            ->join('dosen_staff as ds', 'ds.id', '=', 'dm.id_dosen')
            ->join('hr_biodata as hb', 'hb.id', '=', 'ds.id_hr_biodata')
            ->where('dm.id_jadwal_kelas_matkul', $jadwalKelasMatkulId)
            ->whereNull('dm.deleted_at')
            ->whereNull('ds.deleted_at')
            ->whereNull('hb.deleted_at')
            ->whereNotNull('hb.nama_lengkap')
            ->orderBy('hb.nama_lengkap')
            ->distinct()
            ->pluck('hb.nama_lengkap')
            ->values()
            ->all();

        if ($dosenPengajar === []) {
            $dosenPengajar = DB::table('jadwal_kelas_dosen as jkd')
                ->join('dosen_staff as ds', 'ds.id', '=', 'jkd.id_dosen')
                ->join('hr_biodata as hb', 'hb.id', '=', 'ds.id_hr_biodata')
                ->where('jkd.id_jadwal_kelas_matkul', $jadwalKelasMatkulId)
                ->whereNull('jkd.deleted_at')
                ->whereNull('ds.deleted_at')
                ->whereNull('hb.deleted_at')
                ->whereNotNull('hb.nama_lengkap')
                ->orderBy('hb.nama_lengkap')
                ->distinct()
                ->pluck('hb.nama_lengkap')
                ->values()
                ->all();
        }

        $nilaiTerakhir = DB::table('mahasiswa_nilai_matkul')
            ->selectRaw('MAX(id) as id, id_krs_mahasiswa_matkul')
            ->whereNull('deleted_at')
            ->whereNotNull('id_krs_mahasiswa_matkul')
            ->groupBy('id_krs_mahasiswa_matkul');

        $peserta = DB::table('krs_mahasiswa_matkul as kmm')
            ->join('krs_mahasiswa as km', function ($join): void {
                $join->on('km.id', '=', 'kmm.id_krs_mahasiswa')
                    ->whereNull('km.deleted_at');
            })
            ->join('mahasiswa as m', function ($join): void {
                $join->on('m.id', '=', 'km.id_mahasiswa')
                    ->whereNull('m.deleted_at');
            })
            ->leftJoin('hr_biodata as hb', function ($join): void {
                $join->on('hb.id', '=', 'm.id_hr_biodata')
                    ->whereNull('hb.deleted_at');
            })
            ->leftJoinSub($nilaiTerakhir, 'nilai_terakhir', 'nilai_terakhir.id_krs_mahasiswa_matkul', '=', 'kmm.id')
            ->leftJoin('mahasiswa_nilai_matkul as mnm', 'mnm.id', '=', 'nilai_terakhir.id')
            ->where('kmm.id_jadwal_kelas_matkul', $jadwalKelasMatkulId)
            ->whereNull('kmm.deleted_at')
            ->orderBy('m.nim')
            ->select([
                'kmm.id as id_krs_mahasiswa_matkul',
                'm.id as id_mahasiswa',
                'm.nim',
                'hb.nama_lengkap as nama_mahasiswa',
                'mnm.id as id_mahasiswa_nilai_matkul',
                'mnm.nilai',
                'mnm.bobot',
                'mnm.grade',
                'mnm.is_lulus',
                'mnm.is_publish',
                'mnm.is_final',
            ])
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();

        $cpmkCpl = DB::table('obe_cpmk_cpl as occ')
            ->join('obe_cpmk as cpmk', function ($join): void {
                $join->on('cpmk.id', '=', 'occ.id_obe_cpmk')
                    ->whereNull('cpmk.deleted_at');
            })
            ->join('obe_cpl as cpl', function ($join): void {
                $join->on('cpl.id', '=', 'occ.id_obe_cpl')
                    ->whereNull('cpl.deleted_at');
            })
            ->join('m_kurikulum_matkul as mkm', function ($join): void {
                $join->on('mkm.id', '=', 'cpmk.id_kurikulum_matkul')
                    ->whereNull('mkm.deleted_at');
            })
            ->where('mkm.id_matkul', $kelas->id_matkul)
            ->orderBy('cpl.urutan')
            ->orderBy('cpl.kode')
            ->orderBy('cpmk.urutan')
            ->orderBy('cpmk.kode')
            ->select([
                'occ.id as id_obe_cpmk_cpl',
                'cpmk.id as id_obe_cpmk',
                'cpmk.kode as kode_cpmk',
                'cpmk.deskripsi as deskripsi_cpmk',
                'cpl.id as id_obe_cpl',
                'cpl.kode as kode_cpl',
                'cpl.deskripsi as deskripsi_cpl',
                'occ.bobot_kontribusi',
            ])
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();

        $nilaiCpmkCpl = DB::table('mahasiswa_nilai_cpmk_cpl')
            ->whereIn('id_mahasiswa', array_column($peserta, 'id_mahasiswa'))
            ->where('id_tahun_akademik', $kelas->id_tahun_akademik)
            ->where('id_matkul', $kelas->id_matkul)
            ->whereIn('id_obe_cpmk_cpl', array_column($cpmkCpl, 'id_obe_cpmk_cpl'))
            ->whereNull('id_obe_sub_cpmk')
            ->whereNull('deleted_at')
            ->select([
                'id',
                'id_mahasiswa',
                'id_obe_cpmk_cpl',
                'nilai',
                'is_final',
            ])
            ->get()
            ->groupBy('id_mahasiswa');

        $peserta = array_map(
            static function (array $row) use ($nilaiCpmkCpl): array {
                $row['nilai_cpmk_cpl'] = collect($nilaiCpmkCpl->get($row['id_mahasiswa'], collect()))
                    ->map(static fn (object $detail): array => (array) $detail)
                    ->values()
                    ->all();

                return $row;
            },
            $peserta,
        );

        return [
            'kelas' => array_merge($kelas->toArray(), [
                'dosen_pengajar' => $dosenPengajar,
                'dosen_pengajar_label' => implode(', ', $dosenPengajar),
            ]),
            'peserta' => $peserta,
            'cpmk_cpl' => $cpmkCpl,
        ];
    }
}
