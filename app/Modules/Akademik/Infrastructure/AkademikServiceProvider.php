<?php

namespace App\Modules\Akademik\Infrastructure;

use App\Core\Workflow\Application\Registry\ActorDataSourceRegistry;
use App\Core\Workflow\Application\Registry\ActorResolverRegistry;
use App\Core\Workflow\Application\Registry\WorkflowSubjectAdapterRegistry;
use App\Modules\Akademik\Application\Commands\EnrichMeteorologyRpsCommand;
use App\Modules\Akademik\Application\Commands\ObeTreeCommand;
use App\Modules\Akademik\Application\Commands\PrepareMeteorologyLmsAcademicDataCommand;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMahasiswaAktivitasLaporanRepository;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMahasiswaAktivitasLogbookDokumentasiRepository;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMahasiswaAktivitasLogbookRepository;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMahasiswaAktivitasPembimbingRepository;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMahasiswaAktivitasPersonelRepository;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMahasiswaAktivitasRepository;
use App\Modules\Akademik\Application\Repositories\Aktivitas\EloquentMJenisAktivitasRepository;
use App\Modules\Akademik\Application\Repositories\Dosen\EloquentDosenMatkulRepository;
use App\Modules\Akademik\Application\Repositories\Dosen\EloquentDosenMengajarRepository;
use App\Modules\Akademik\Application\Repositories\Dosen\EloquentDosenPenugasanRepository;
use App\Modules\Akademik\Application\Repositories\Dosen\EloquentDosenSetingSksRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentCpJadwalConfigAvailabilityRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentCpJadwalConfigMainRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentCpJadwalConfigRoomMatkulRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentCpJadwalConfigTimeRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentJadwalKelasDosenRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentJadwalKelasMatkulRealisasiRepository;
use App\Modules\Akademik\Application\Repositories\Jadwal\EloquentJadwalKelasMatkulRepository;
use App\Modules\Akademik\Application\Repositories\Kalender\EloquentKalenderAkademikRepository;
use App\Modules\Akademik\Application\Repositories\KRS\EloquentKrsMahasiswaMatkulRepository;
use App\Modules\Akademik\Application\Repositories\KRS\EloquentKrsMahasiswaRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMKurikulumBatasSksRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMKurikulumDokumenRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMKurikulumJenisRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMKurikulumMatkulRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMKurikulumRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMMatkulKelompokRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMMatkulRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentMMatkulSifatRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeAssesmentComponentRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeBahanKajianRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeCplRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeCpmkCplRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeCpmkRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeKategoriRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeMetodeAssesmentRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeMetodePembelajaranRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeProfilLulusanCplRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeProfilLulusanRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeRpsPertemuanCpmkRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeRpsPertemuanRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeRpsRepository;
use App\Modules\Akademik\Application\Repositories\Kurikulum\EloquentObeSubCpmkRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentMAgendaAkademikRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentMKategoriAgendaRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentMNilaiBobotRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentMPerguruanTinggiRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentMProdiAllRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentMTahunAkademikRepository;
use App\Modules\Akademik\Application\Repositories\Master\EloquentProgramKuliahRepository;
use App\Modules\Akademik\Application\Repositories\Penilaian\EloquentMahasiswaKonversiNilaiRepository;
use App\Modules\Akademik\Application\Repositories\Penilaian\EloquentMahasiswaKonversiRepository;
use App\Modules\Akademik\Application\Repositories\Penilaian\EloquentMahasiswaNilaiMatkulRepository;
use App\Modules\Akademik\Application\Repositories\Penilaian\EloquentStudiTranskripNilaiRepository;
use App\Modules\Akademik\Application\Repositories\Penilaian\EloquentStudiTranskripRepository;
use App\Modules\Akademik\Application\Repositories\Perwalian\EloquentDosenPerwalianRepository;
use App\Modules\Akademik\Application\Workflow\StudentAdvisorOfRequesterResolver;
use App\Modules\Akademik\Application\Workflow\StudyPlanWorkflowAdapter;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasLaporanRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasLogbookDokumentasiRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasLogbookRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasPembimbingRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasPersonelRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MahasiswaAktivitasRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Aktivitas\MJenisAktivitasRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenMengajarRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenPenugasanRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Dosen\DosenSetingSksRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\CpJadwalConfigAvailabilityRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\CpJadwalConfigMainRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\CpJadwalConfigRoomMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\CpJadwalConfigTimeRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasDosenRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasMatkulRealisasiRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Jadwal\JadwalKelasMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kalender\KalenderAkademikRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\KRS\KrsMahasiswaMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\KRS\KrsMahasiswaRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumBatasSksRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumDokumenRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumJenisRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MKurikulumRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MMatkulKelompokRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\MMatkulSifatRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeAssesmentComponentRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeBahanKajianRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeCplRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeCpmkCplRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeCpmkRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeKategoriRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeMetodeAssesmentRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeMetodePembelajaranRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeProfilLulusanCplRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeProfilLulusanRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsPertemuanCpmkRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsPertemuanRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeRpsRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Kurikulum\ObeSubCpmkRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\MAgendaAkademikRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\MKategoriAgendaRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\MNilaiBobotRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\MPerguruanTinggiRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\MProdiAllRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\MTahunAkademikRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Master\ProgramKuliahRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Penilaian\MahasiswaKonversiNilaiRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Penilaian\MahasiswaKonversiRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Penilaian\MahasiswaNilaiMatkulRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Penilaian\StudiTranskripNilaiRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Penilaian\StudiTranskripRepositoryInterface;
use App\Modules\Akademik\Domain\Contracts\Perwalian\DosenPerwalianRepositoryInterface;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasLaporanPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasLogbookDokumentasiPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasLogbookPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasPembimbingPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasPersonelPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MahasiswaAktivitasPolicy;
use App\Modules\Akademik\Domain\Policies\Aktivitas\MJenisAktivitasPolicy;
use App\Modules\Akademik\Domain\Policies\Dosen\DosenMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\Dosen\DosenMengajarPolicy;
use App\Modules\Akademik\Domain\Policies\Dosen\DosenPenugasanPolicy;
use App\Modules\Akademik\Domain\Policies\Dosen\DosenSetingSksPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\CpJadwalConfigAvailabilityPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\CpJadwalConfigMainPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\CpJadwalConfigRoomMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\CpJadwalConfigTimePolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\JadwalKelasDosenPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\JadwalKelasMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\JadwalKelasMatkulRealisasiPolicy;
use App\Modules\Akademik\Domain\Policies\Jadwal\SummaryPolicy as JadwalSummaryPolicy;
use App\Modules\Akademik\Domain\Policies\Kalender\KalenderAkademikPolicy;
use App\Modules\Akademik\Domain\Policies\KRS\KrsAnalyticsPolicy;
use App\Modules\Akademik\Domain\Policies\KRS\KrsMahasiswaMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\KRS\KrsMahasiswaPolicy;
use App\Modules\Akademik\Domain\Policies\KRS\KRSStatusPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\KurikulumSummaryPolicy as ReadModelKurikulumSummaryPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MKurikulumBatasSksPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MKurikulumDokumenPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MKurikulumJenisPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MKurikulumMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MKurikulumPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MMatkulKelompokPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\MMatkulSifatPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeAssesmentComponentPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeBahanKajianPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeCplPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeCpmkCplPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeCpmkPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeKategoriPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeMetodeAssesmentPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeMetodePembelajaranPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeProfilLulusanCplPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeProfilLulusanPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeRpsPertemuanCpmkPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeRpsPertemuanPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeRpsPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\ObeSubCpmkPolicy;
use App\Modules\Akademik\Domain\Policies\Kurikulum\SummaryPolicy as KurikulumSummaryPolicy;
use App\Modules\Akademik\Domain\Policies\Master\MAgendaAkademikPolicy;
use App\Modules\Akademik\Domain\Policies\Master\MKategoriAgendaPolicy;
use App\Modules\Akademik\Domain\Policies\Master\MNilaiBobotPolicy;
use App\Modules\Akademik\Domain\Policies\Master\MPerguruanTinggiPolicy;
use App\Modules\Akademik\Domain\Policies\Master\MProdiAllPolicy;
use App\Modules\Akademik\Domain\Policies\Master\MTahunAkademikPolicy;
use App\Modules\Akademik\Domain\Policies\Master\ProgramKuliahPolicy;
use App\Modules\Akademik\Domain\Policies\Penilaian\MahasiswaKonversiNilaiPolicy;
use App\Modules\Akademik\Domain\Policies\Penilaian\MahasiswaKonversiPolicy;
use App\Modules\Akademik\Domain\Policies\Penilaian\MahasiswaNilaiMatkulPolicy;
use App\Modules\Akademik\Domain\Policies\Penilaian\PenilaianSummaryPolicy;
use App\Modules\Akademik\Domain\Policies\Penilaian\StudiTranskripNilaiPolicy;
use App\Modules\Akademik\Domain\Policies\Penilaian\StudiTranskripPolicy;
use App\Modules\Akademik\Domain\Policies\Perwalian\DosenPerwalianPolicy;
use App\Modules\Akademik\Domain\Policies\Perwalian\PerwalianDosenPolicy;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLaporan;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbook;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasLogbookDokumentasi;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPembimbing;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MahasiswaAktivitasPersonel;
use App\Modules\Akademik\Infrastructure\Eloquent\Aktivitas\MJenisAktivitas;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenMengajar;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenPenugasan;
use App\Modules\Akademik\Infrastructure\Eloquent\Dosen\DosenSetingSks;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigAvailability;
// use App\Modules\Akademik\Infrastructure\Eloquent\Matkul\MMatkulKelompok;
// use App\Modules\Akademik\Domain\Policies\Matkul\MMatkulKelompokPolicy;
// use App\Modules\Akademik\Application\Repositories\Matkul\EloquentMMatkulKelompokRepository;
// use App\Modules\Akademik\Domain\Contracts\Matkul\MMatkulKelompokRepositoryInterface;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigMain;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigRoomMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\CpJadwalConfigTime;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasDosen;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\JadwalKelasMatkulRealisasi;
use App\Modules\Akademik\Infrastructure\Eloquent\Jadwal\VwSummaryJadwalSemester;
use App\Modules\Akademik\Infrastructure\Eloquent\Kalender\KalenderAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\KrsMahasiswaMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwKontrakStudi;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwMonitoringKrsMahasiswaAktif;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeKrsSemester;
use App\Modules\Akademik\Infrastructure\Eloquent\KRS\VwResumeStudiAngkatan;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulum;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumBatasSks;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumDokumen;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumJenis;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MKurikulumMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulKelompok;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\MMatkulSifat;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeAssesmentComponent;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeBahanKajian;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpl;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmk;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeCpmkCpl;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeKategori;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodeAssesment;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeMetodePembelajaran;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusan;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeProfilLulusanCpl;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRps;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuan;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeRpsPertemuanCpmk;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\ObeSubCpmk;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumObe;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwKurikulumSummarySemester;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwMatrixCplProfil;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwProgramKuliahResume;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwSummaryProfilLulusan;
use App\Modules\Akademik\Infrastructure\Eloquent\Kurikulum\VwSummaryProfilMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MAgendaAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MKategoriAgenda;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MNilaiBobot;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MPerguruanTinggi;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MProdiAll;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\MTahunAkademik;
use App\Modules\Akademik\Infrastructure\Eloquent\Master\ProgramKuliah;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversi;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaKonversiNilai;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\MahasiswaNilaiMatkul;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskrip;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\StudiTranskripNilai;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwIpkHistorisMahasiswa;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwResumeIpkProdi;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwResumeIpkProdiAngkatan;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwResumeIpSemester;
use App\Modules\Akademik\Infrastructure\Eloquent\Penilaian\VwSummaryKelasPenilaian;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\DosenPerwalian;
use App\Modules\Akademik\Infrastructure\Eloquent\Perwalian\VwDosenWaliInformasi;
use App\Modules\Akademik\Infrastructure\Workflow\StudentAdvisorActorDataSource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AkademikServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MNilaiBobotRepositoryInterface::class, EloquentMNilaiBobotRepository::class);
        $this->app->bind(MahasiswaAktivitasLogbookDokumentasiRepositoryInterface::class, EloquentMahasiswaAktivitasLogbookDokumentasiRepository::class);
        $this->app->bind(MahasiswaAktivitasLaporanRepositoryInterface::class, EloquentMahasiswaAktivitasLaporanRepository::class);
        $this->app->bind(MahasiswaAktivitasLogbookRepositoryInterface::class, EloquentMahasiswaAktivitasLogbookRepository::class);
        $this->app->bind(MahasiswaAktivitasPembimbingRepositoryInterface::class, EloquentMahasiswaAktivitasPembimbingRepository::class);
        $this->app->bind(KalenderAkademikRepositoryInterface::class, EloquentKalenderAkademikRepository::class);
        $this->app->bind(JadwalKelasMatkulRealisasiRepositoryInterface::class, EloquentJadwalKelasMatkulRealisasiRepository::class);
        $this->app->bind(DosenSetingSksRepositoryInterface::class, EloquentDosenSetingSksRepository::class);
        $this->app->bind(DosenPerwalianRepositoryInterface::class, EloquentDosenPerwalianRepository::class);
        $this->app->bind(StudiTranskripNilaiRepositoryInterface::class, EloquentStudiTranskripNilaiRepository::class);
        $this->app->bind(StudiTranskripRepositoryInterface::class, EloquentStudiTranskripRepository::class);
        $this->app->bind(ObeRpsPertemuanCpmkRepositoryInterface::class, EloquentObeRpsPertemuanCpmkRepository::class);
        $this->app->bind(ObeAssesmentComponentRepositoryInterface::class, EloquentObeAssesmentComponentRepository::class);
        $this->app->bind(ObeRpsPertemuanRepositoryInterface::class, EloquentObeRpsPertemuanRepository::class);
        $this->app->bind(ObeMetodeAssesmentRepositoryInterface::class, EloquentObeMetodeAssesmentRepository::class);
        $this->app->bind(ObeMetodePembelajaranRepositoryInterface::class, EloquentObeMetodePembelajaranRepository::class);
        $this->app->bind(ObeRpsRepositoryInterface::class, EloquentObeRpsRepository::class);
        $this->app->bind(JadwalKelasDosenRepositoryInterface::class, EloquentJadwalKelasDosenRepository::class);
        $this->app->bind(CpJadwalConfigRoomMatkulRepositoryInterface::class, EloquentCpJadwalConfigRoomMatkulRepository::class);
        $this->app->bind(CpJadwalConfigTimeRepositoryInterface::class, EloquentCpJadwalConfigTimeRepository::class);
        $this->app->bind(CpJadwalConfigAvailabilityRepositoryInterface::class, EloquentCpJadwalConfigAvailabilityRepository::class);
        $this->app->bind(CpJadwalConfigMainRepositoryInterface::class, EloquentCpJadwalConfigMainRepository::class);
        $this->app->bind(JadwalKelasMatkulRepositoryInterface::class, EloquentJadwalKelasMatkulRepository::class);
        $this->app->bind(ObeSubCpmkRepositoryInterface::class, EloquentObeSubCpmkRepository::class);
        $this->app->bind(ObeCpmkCplRepositoryInterface::class, EloquentObeCpmkCplRepository::class);
        $this->app->bind(ObeCpmkRepositoryInterface::class, EloquentObeCpmkRepository::class);
        $this->app->bind(ObeBahanKajianRepositoryInterface::class, EloquentObeBahanKajianRepository::class);
        $this->app->bind(MMatkulRepositoryInterface::class, EloquentMMatkulRepository::class);
        $this->app->bind(MMatkulSifatRepositoryInterface::class, EloquentMMatkulSifatRepository::class);
        $this->app->bind(ObeProfilLulusanCplRepositoryInterface::class, EloquentObeProfilLulusanCplRepository::class);
        $this->app->bind(ObeCplRepositoryInterface::class, EloquentObeCplRepository::class);
        $this->app->bind(ObeKategoriRepositoryInterface::class, EloquentObeKategoriRepository::class);
        $this->app->bind(ObeProfilLulusanRepositoryInterface::class, EloquentObeProfilLulusanRepository::class);
        $this->app->bind(MKategoriAgendaRepositoryInterface::class, EloquentMKategoriAgendaRepository::class);
        $this->app->bind(ProgramKuliahRepositoryInterface::class, EloquentProgramKuliahRepository::class);
        $this->app->bind(MahasiswaNilaiMatkulRepositoryInterface::class, EloquentMahasiswaNilaiMatkulRepository::class);
        $this->app->bind(MahasiswaKonversiNilaiRepositoryInterface::class, EloquentMahasiswaKonversiNilaiRepository::class);
        $this->app->bind(MahasiswaKonversiRepositoryInterface::class, EloquentMahasiswaKonversiRepository::class);
        $this->app->bind(MahasiswaKelasRepositoryInterface::class, EloquentMahasiswaKelasRepository::class);
        $this->app->bind(MahasiswaAktivitasPersonelRepositoryInterface::class, EloquentMahasiswaAktivitasPersonelRepository::class);
        $this->app->bind(MahasiswaAktivitasRepositoryInterface::class, EloquentMahasiswaAktivitasRepository::class);
        $this->app->bind(MTahunAkademikRepositoryInterface::class, EloquentMTahunAkademikRepository::class);
        $this->app->bind(KrsMahasiswaMatkulRepositoryInterface::class, EloquentKrsMahasiswaMatkulRepository::class);
        $this->app->bind(KrsMahasiswaRepositoryInterface::class, EloquentKrsMahasiswaRepository::class);
        $this->app->bind(HrSertifikatKompetensiRepositoryInterface::class, EloquentHrSertifikatKompetensiRepository::class);
        $this->app->bind(HrRiwayatJabatanRepositoryInterface::class, EloquentHrRiwayatJabatanRepository::class);
        $this->app->bind(HrRiwayatPangkatRepositoryInterface::class, EloquentHrRiwayatPangkatRepository::class);
        $this->app->bind(DosenPenugasanRepositoryInterface::class, EloquentDosenPenugasanRepository::class);
        $this->app->bind(DosenMengajarRepositoryInterface::class, EloquentDosenMengajarRepository::class);
        $this->app->bind(DosenMatkulRepositoryInterface::class, EloquentDosenMatkulRepository::class);
        $this->app->bind(MProdiAllRepositoryInterface::class, EloquentMProdiAllRepository::class);
        $this->app->bind(MPerguruanTinggiRepositoryInterface::class, EloquentMPerguruanTinggiRepository::class);
        $this->app->bind(MMatkulKelompokRepositoryInterface::class, EloquentMMatkulKelompokRepository::class);
        $this->app->bind(MKurikulumMatkulRepositoryInterface::class, EloquentMKurikulumMatkulRepository::class);
        $this->app->bind(MKurikulumJenisRepositoryInterface::class, EloquentMKurikulumJenisRepository::class);
        $this->app->bind(MKurikulumDokumenRepositoryInterface::class, EloquentMKurikulumDokumenRepository::class);
        $this->app->bind(MKurikulumBatasSksRepositoryInterface::class, EloquentMKurikulumBatasSksRepository::class);
        $this->app->bind(MKurikulumRepositoryInterface::class, EloquentMKurikulumRepository::class);
        $this->app->bind(MJenisAktivitasRepositoryInterface::class, EloquentMJenisAktivitasRepository::class);
        $this->app->bind(MAgendaAkademikRepositoryInterface::class, EloquentMAgendaAkademikRepository::class);
        $this->registerCommands();
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Routes/api.php');
        $this->app->make(ActorResolverRegistry::class)->register($this->app->make(StudentAdvisorOfRequesterResolver::class));
        $this->app->make(ActorDataSourceRegistry::class)->register($this->app->make(StudentAdvisorActorDataSource::class));
        $this->app->make(WorkflowSubjectAdapterRegistry::class)->register($this->app->make(StudyPlanWorkflowAdapter::class));
        $this->registerPolicies();
    }

    private function registerPolicies(): void
    {
        $policies = [
            MNilaiBobot::class => MNilaiBobotPolicy::class,
            MahasiswaAktivitasLogbookDokumentasi::class => MahasiswaAktivitasLogbookDokumentasiPolicy::class,
            MahasiswaAktivitasLaporan::class => MahasiswaAktivitasLaporanPolicy::class,
            MahasiswaAktivitasLogbook::class => MahasiswaAktivitasLogbookPolicy::class,
            MahasiswaAktivitasPembimbing::class => MahasiswaAktivitasPembimbingPolicy::class,
            KalenderAkademik::class => KalenderAkademikPolicy::class,
            VwDosenWaliInformasi::class => PerwalianDosenPolicy::class,
            JadwalKelasMatkulRealisasi::class => JadwalKelasMatkulRealisasiPolicy::class,
            DosenSetingSks::class => DosenSetingSksPolicy::class,
            DosenPerwalian::class => DosenPerwalianPolicy::class,
            VwResumeIpSemester::class => PenilaianSummaryPolicy::class,
            StudiTranskripNilai::class => StudiTranskripNilaiPolicy::class,
            StudiTranskrip::class => StudiTranskripPolicy::class,
            VwResumeIpkProdiAngkatan::class => PenilaianSummaryPolicy::class,
            VwResumeIpkProdi::class => PenilaianSummaryPolicy::class,
            VwIpkHistorisMahasiswa::class => PenilaianSummaryPolicy::class,
            VwSummaryKelasPenilaian::class => PenilaianSummaryPolicy::class,
            ObeRpsPertemuanCpmk::class => ObeRpsPertemuanCpmkPolicy::class,
            VwKontrakStudi::class => KRSStatusPolicy::class,
            VwMonitoringKrsMahasiswaAktif::class => KrsAnalyticsPolicy::class,
            VwResumeKrsSemester::class => KrsAnalyticsPolicy::class,
            VwResumeStudiAngkatan::class => KrsAnalyticsPolicy::class,
            VwMatrixCplProfil::class => ReadModelKurikulumSummaryPolicy::class,
            ObeAssesmentComponent::class => ObeAssesmentComponentPolicy::class,
            ObeRpsPertemuan::class => ObeRpsPertemuanPolicy::class,
            ObeMetodeAssesment::class => ObeMetodeAssesmentPolicy::class,
            ObeMetodePembelajaran::class => ObeMetodePembelajaranPolicy::class,
            ObeRps::class => ObeRpsPolicy::class,
            VwSummaryProfilMatkul::class => ReadModelKurikulumSummaryPolicy::class,
            VwSummaryProfilLulusan::class => ReadModelKurikulumSummaryPolicy::class,
            VwSummaryJadwalSemester::class => JadwalSummaryPolicy::class,
            JadwalKelasDosen::class => JadwalKelasDosenPolicy::class,
            VwProgramKuliahResume::class => KurikulumSummaryPolicy::class,
            CpJadwalConfigRoomMatkul::class => CpJadwalConfigRoomMatkulPolicy::class,
            CpJadwalConfigTime::class => CpJadwalConfigTimePolicy::class,
            CpJadwalConfigAvailability::class => CpJadwalConfigAvailabilityPolicy::class,
            CpJadwalConfigMain::class => CpJadwalConfigMainPolicy::class,
            VwKurikulumSummarySemester::class => KurikulumSummaryPolicy::class,
            JadwalKelasMatkul::class => JadwalKelasMatkulPolicy::class,
            ObeSubCpmk::class => ObeSubCpmkPolicy::class,
            ObeCpmkCpl::class => ObeCpmkCplPolicy::class,
            ObeCpmk::class => ObeCpmkPolicy::class,
            ObeBahanKajian::class => ObeBahanKajianPolicy::class,
            VwKurikulumObe::class => KurikulumSummaryPolicy::class,
            MMatkul::class => MMatkulPolicy::class,
            MMatkulSifat::class => MMatkulSifatPolicy::class,
            ObeProfilLulusanCpl::class => ObeProfilLulusanCplPolicy::class,
            ObeCpl::class => ObeCplPolicy::class,
            ObeKategori::class => ObeKategoriPolicy::class,
            ObeProfilLulusan::class => ObeProfilLulusanPolicy::class,
            MKategoriAgenda::class => MKategoriAgendaPolicy::class,
            ProgramKuliah::class => ProgramKuliahPolicy::class,
            MahasiswaNilaiMatkul::class => MahasiswaNilaiMatkulPolicy::class,
            MahasiswaKonversiNilai::class => MahasiswaKonversiNilaiPolicy::class,
            MahasiswaKonversi::class => MahasiswaKonversiPolicy::class,
            MahasiswaKelas::class => MahasiswaKelasPolicy::class,
            MahasiswaAktivitasPersonel::class => MahasiswaAktivitasPersonelPolicy::class,
            MahasiswaAktivitas::class => MahasiswaAktivitasPolicy::class,
            MTahunAkademik::class => MTahunAkademikPolicy::class,
            KrsMahasiswaMatkul::class => KrsMahasiswaMatkulPolicy::class,
            KrsMahasiswa::class => KrsMahasiswaPolicy::class,
            HrSertifikatKompetensi::class => HrSertifikatKompetensiPolicy::class,
            HrRiwayatJabatan::class => HrRiwayatJabatanPolicy::class,
            HrRiwayatPangkat::class => HrRiwayatPangkatPolicy::class,
            DosenPenugasan::class => DosenPenugasanPolicy::class,
            DosenMengajar::class => DosenMengajarPolicy::class,
            DosenMatkul::class => DosenMatkulPolicy::class,
            MProdiAll::class => MProdiAllPolicy::class,
            MPerguruanTinggi::class => MPerguruanTinggiPolicy::class,
            MMatkulKelompok::class => MMatkulKelompokPolicy::class,
            MKurikulumMatkul::class => MKurikulumMatkulPolicy::class,
            MKurikulumJenis::class => MKurikulumJenisPolicy::class,
            MKurikulumDokumen::class => MKurikulumDokumenPolicy::class,
            MKurikulumBatasSks::class => MKurikulumBatasSksPolicy::class,
            MKurikulum::class => MKurikulumPolicy::class,
            MJenisAktivitas::class => MJenisAktivitasPolicy::class,
            MAgendaAkademik::class => MAgendaAkademikPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (! class_exists($policy)) {
                continue;
            }

            Gate::policy($model, $policy);
        }
    }

    private function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            ObeTreeCommand::class,
            PrepareMeteorologyLmsAcademicDataCommand::class,
            EnrichMeteorologyRpsCommand::class,
        ]);
    }
}
