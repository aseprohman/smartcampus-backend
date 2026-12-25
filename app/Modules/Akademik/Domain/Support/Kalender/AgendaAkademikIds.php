<?php

namespace App\Modules\Akademik\Domain\Support\Kalender;

final class AgendaAkademikIds
{
    public const PEMBUKAAN_PENGISIAN_FORMULIR_PMB = 1;

    public const UJIAN_SARINGAN_MASUK = 2;

    public const PENETAPAN_STATUS_MAHASISWA_BARU = 3;

    public const PEMBUKAAN_KELAS_KULIAH = 4;

    public const REGISTRASI_PERWALIAN = 5;

    public const PERUBAHAN_RENCANA_STUDI = 6;

    public const BATAS_PEMBAYARAN_BIAYA_MAHASISWA_BARU = 7;

    public const BATAS_PEMBAYARAN_BIAYA_PENDIDIKAN = 8;

    public const MASA_PERKULIAHAN = 9;

    public const UTS = 10;

    public const UAS = 11;

    public const ENTRY_NILAI_PERKULIAHAN = 12;

    public const PEMASUKAN_NILAI_MBKM = 13;

    public const PERUBAHAN_NILAI_PERKULIAHAN = 14;

    public const PENCATATAN_KEGIATAN_MBKM = 15;

    public const PENCATATAN_KEGIATAN_KP_TA_TESIS_DISERTASI = 16;

    public const PEMASUKAN_NILAI_MATA_KULIAH_KP_TA_TESIS_DISERTASI = 17;

    public const PERUBAHAN_NILAI_MATA_KULIAH_KP_TA_TESIS_DISERTASI = 18;

    public const PERUBAHAN_NILAI_MBKM = 19;

    public const PENGISIAN_PORTOFOLIO = 20;

    public const VERIFIKASI_PORTOFOLIO = 21;

    public const PENYELESAIAN_KASUS_BATAS_WAKTU_STUDI = 22;

    public const PENYELESAIAN_KASUS_MAHASISWA_TIDAK_MENDAFTAR_SEMESTERAN = 23;

    public const PEMBUKAAN_PENGAJUAN_WISUDA = 24;

    public const BATAS_WAKTU_PEMENUHAN_PERSYARATAN_ADMINISTRASI_KELULUSAN = 25;

    public const YUDISIUM = 26;

    public const PENERBITAN_IJAZAH = 27;

    public const SURVEY_KUESIONER_EDOMM = 28;

    public const SURVEY_KUESIONER_WISUDA = 29;

    /** @return list<int> */
    public static function krsWindows(): array
    {
        return [self::REGISTRASI_PERWALIAN, self::PERUBAHAN_RENCANA_STUDI];
    }
}
