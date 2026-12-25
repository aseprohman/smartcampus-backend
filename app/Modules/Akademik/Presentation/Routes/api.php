<?php

use Illuminate\Support\Facades\Route;

Route::prefix('api/akademik')
    ->name('akademik.')
    ->middleware(['api', 'force.json', 'request.id', 'security.headers'])
    ->group(function (): void {
        Route::middleware(['auth:api'])->group(function (): void {
            require __DIR__.'/Master/JenisAgenda.php';
            require __DIR__.'/Aktivitas/Jenis.php';
            require __DIR__.'/Kurikulum/MasterKurikulum.php';
            require __DIR__.'/Kurikulum/BatasSks.php';
            require __DIR__.'/Kurikulum/Dokumen.php';
            require __DIR__.'/Kurikulum/Jenis.php';
            require __DIR__.'/Kurikulum/Matkul.php';
            require __DIR__.'/Master/Universitas.php';
            require __DIR__.'/Master/Prodi.php';
            require __DIR__.'/KRS/Register.php';
            require __DIR__.'/KRS/Matkul.php';
            require __DIR__.'/Master/TahunAkademik.php';
            require __DIR__.'/Aktivitas/Mahasiswa.php';
            require __DIR__.'/Aktivitas/Personel.php';
            require __DIR__.'/Mahasiswa/Kelas.php';
            require __DIR__.'/Penilaian/Konversi.php';
            require __DIR__.'/Penilaian/KonversiNilai.php';
            require __DIR__.'/Penilaian/NilaiMatkul.php';
            require __DIR__.'/Master/ProgramKuliah.php';
            require __DIR__.'/Master/KategoriAgenda.php';
            require __DIR__.'/Dosen/Pengampu.php';
            require __DIR__.'/Dosen/Mengajar.php';
            require __DIR__.'/Dosen/Penugasan.php';
            require __DIR__.'/Kurikulum/KategoriObe.php';
            require __DIR__.'/Kurikulum/ProfilLulusan.php';
            require __DIR__.'/Kurikulum/Cpl.php';
            require __DIR__.'/Kurikulum/CplProfil.php';
            require __DIR__.'/Kurikulum/MatkulKelompok.php';
            require __DIR__.'/Kurikulum/MatkulKategori.php';
            require __DIR__.'/Kurikulum/Summary.php';
            require __DIR__.'/Kurikulum/Analytics.php';
            require __DIR__.'/Kurikulum/BahanKajian.php';
            require __DIR__.'/Kurikulum/MatkulOnKurikulum.php';
            require __DIR__.'/Kurikulum/Cpmk.php';
            require __DIR__.'/Kurikulum/CpmkCpl.php';
            require __DIR__.'/Kurikulum/Subcpmk.php';
            require __DIR__.'/Jadwal/Kelas.php';
            require __DIR__.'/Jadwal/ConfigMain.php';
            require __DIR__.'/Jadwal/ConfigAvailability.php';
            require __DIR__.'/Jadwal/ConfigTime.php';
            require __DIR__.'/Jadwal/ConfigRoom.php';
            require __DIR__.'/Jadwal/Generator.php';
            require __DIR__.'/Jadwal/KelasDosen.php';
            require __DIR__.'/Jadwal/Summary.php';
            require __DIR__.'/Jadwal/TanggalPerkuliahan.php';
            require __DIR__.'/Kurikulum/Rps.php';
            require __DIR__.'/Kurikulum/MetodePembelajaran.php';
            require __DIR__.'/Kurikulum/MetodeAssesment.php';
            require __DIR__.'/Kurikulum/RpsPertemuan.php';
            require __DIR__.'/Kurikulum/RpsAssesmentComponent.php';
            require __DIR__.'/KRS/Status.php';
            require __DIR__.'/KRS/Analytics.php';
            require __DIR__.'/Kurikulum/RpsPertemuanCpmk.php';
            require __DIR__.'/Penilaian/Summary.php';
            require __DIR__.'/Penilaian/Transkrip.php';
            require __DIR__.'/Penilaian/TranskripNilai.php';
            require __DIR__.'/Perwalian/Assignment.php';
            require __DIR__.'/Dosen/SetingSks.php';
            require __DIR__.'/Jadwal/Realisasi.php';
            require __DIR__.'/Perwalian/Dosen.php';
            require __DIR__.'/Kalender/Kalender.php';
            require __DIR__.'/Aktivitas/Pembimbing.php';
            require __DIR__.'/Aktivitas/Logbook.php';
            require __DIR__.'/Aktivitas/Laporan.php';
            require __DIR__.'/Aktivitas/Dokumentasi.php';
            require __DIR__.'/Master/NilaiBobot.php';
        });
    });

require __DIR__.'/SelfService/Lecturer.php';
