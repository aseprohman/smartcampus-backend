BEGIN;

DO $guard$
BEGIN
    IF EXISTS (
        SELECT 1 FROM public.m_ruangan
        WHERE info->>'source' = 'dummy_ruangan_tematik_20260712'
    ) THEN
        RAISE EXCEPTION 'Batch dummy_ruangan_tematik_20260712 sudah pernah diinput';
    END IF;
END
$guard$;

CREATE TEMP TABLE room_plan AS
WITH themes(id_prodi, kode_prodi, daftar) AS (
    VALUES
        (1, 'MNJ', ARRAY['Manajemen Strategis','Pemasaran','Keuangan Bisnis','SDM','Operasi Bisnis','Riset Pasar','Kewirausahaan','Analitik Bisnis','Negosiasi','Simulasi Bisnis']),
        (2, 'SIG', ARRAY['Linguistik','Penerjemahan','Fonetik','Sastra Dunia','Academic Writing','Public Speaking','Kajian Budaya','Bahasa Digital','Drama','English Testing']),
        (3, 'HI', ARRAY['Diplomasi','Studi Global','Geopolitik','ASEAN','Perdamaian','Kebijakan Luar Negeri','Model PBB','Keamanan Global','Ekonomi Politik','Studi Kawasan']),
        (4, 'AN', ARRAY['Kebijakan Publik','Tata Kelola','Administrasi Publik','Pelayanan Publik','Otonomi Daerah','Manajemen Publik','Perencanaan Publik','Governansi Digital','Kajian Kebijakan','Simulasi Publik']),
        (5, 'FAR', ARRAY['Farmasetika','Farmakologi','Kimia Farmasi','Mikrobiologi','Bahan Alam','Teknologi Sediaan','Farmasi Klinik','Analisis Obat','Biologi Farmasi','Steril']),
        (6, 'TP', ARRAY['Kimia Pangan','Mikrobiologi Pangan','Sensori Pangan','Rekayasa Proses','Pengolahan Pangan','Keamanan Pangan','Gizi Pangan','Fermentasi','Pengemasan','Pilot Plant Pangan']),
        (7, 'TIP', ARRAY['Sistem Agroindustri','Teknologi Pascapanen','Rantai Pasok Agro','Ergonomi Industri','Proses Agro','Mutu Agroindustri','Bioindustri','Mesin Pertanian','Analitik Agro','Pilot Plant Agro']),
        (8, 'SI', ARRAY['Sistem Enterprise','Basis Data','Analitik Data','Proses Bisnis','Audit Sistem','UX Research','ERP','Business Intel','Tata Kelola TI','Inovasi Digital']),
        (9, 'TIF', ARRAY['Algoritma','Kecerdasan Buatan','Rekayasa Perangkat','Jaringan Komputer','Keamanan Siber','Komputasi Awan','Grafika Komputer','Robotika Cerdas','Data Science','Sistem Terdistribusi']),
        (10, 'ABA', ARRAY['Eksperimen Umum','Komputasi Dasar','Bahasa Terapan','Riset Dasar','Statistika Dasar','Multimedia','Kreativitas','Diskusi Akademik','Simulasi','Kolaborasi']),
        (11, 'IF', ARRAY['Algoritma Lanjut','AI dan Robotika','Rekayasa Perangkat','Jaringan Cerdas','Keamanan Siber','Komputasi Awan','Grafika Visual','Sains Data','Sistem Paralel','IoT']),
        (12, 'II', ARRAY['Sistem Informasi','Arsitektur Enterprise','Transformasi Digital','Analitik Bisnis','Basis Data','UX dan Interaksi','Tata Kelola TI','ERP Terpadu','Inovasi Produk','Proses Digital']),
        (13, 'EL', ARRAY['Sistem Digital','Elektronika Daya','Instrumentasi','Mikroelektronika','Kendali Otomatis','Sirkuit Terpadu','Embedded System','Pengukuran Listrik','Robotika','Sinyal']),
        (14, 'ET', ARRAY['Antena','Komunikasi Digital','Jaringan Seluler','Serat Optik','Gelombang Mikro','Radio Software','Satelit','Telematika','Sistem Radar','Transmisi']),
        (15, 'EP', ARRAY['Mesin Listrik','Sistem Tenaga','Tegangan Tinggi','Energi Terbarukan','Proteksi Daya','Smart Grid','Konversi Energi','Distribusi Listrik','Kualitas Daya','Pembangkit']),
        (16, 'EB', ARRAY['Instrumentasi Medis','Biomekanika','Biosinyal','Pencitraan Medis','Biomaterial','Rehabilitasi','Sensor Biomedis','Teknik Klinis','Prostetik','Bioinformatika']),
        (17, 'TI', ARRAY['Sistem Produksi','Ergonomi','Otomasi Industri','Riset Operasi','Logistik','Manufaktur','Rekayasa Kualitas','Simulasi Industri','Sistem Kerja','Metrologi']),
        (18, 'MR', ARRAY['Manajemen Teknologi','Inovasi Industri','Ekonomi Rekayasa','Strategi Operasi','Rantai Pasok','Proyek Rekayasa','Analitik Keputusan','Desain Organisasi','Startup Teknologi','Sistem Nilai']),
        (19, 'TK', ARRAY['Operasi Teknik Kimia','Reaktor Kimia','Proses Pemisahan','Termodinamika','Kontrol Proses','Kimia Analitik','Bioproses','Keselamatan Proses','Pilot Plant Kimia','Fluida']),
        (20, 'TF', ARRAY['Instrumentasi Fisika','Fisika Bangunan','Akustik','Kontrol Cerdas','Optika Terapan','Energi dan Termal','Sensor Fotonik','Komputasi Fisika','Material Pintar','Getaran']),
        (21, 'TB', ARRAY['Bioenergi','Biomassa','Kemurgi','Biorefinery','Konversi Termal','Bahan Hayati','Proses Bioenergi','Energi Biomassa','Kimia Terbarukan','Pilot Plant Bio']),
        (22, 'MS', ARRAY['Manufaktur Mesin','Termofluida','Konstruksi Mesin','Mekatronika','Motor Bakar','Aerodinamika','CAD dan CAM','Material Teknik','Getaran Mekanik','Energi Mesin']),
        (23, 'AE', ARRAY['Aerodinamika','Struktur Pesawat','Propulsi','Mekanika Terbang','Avionika','Terowongan Angin','Desain Pesawat','Sistem Antariksa','Komposit Pesawat','Simulasi Penerbangan']),
        (24, 'MT', ARRAY['Karakterisasi Material','Metalurgi','Polimer','Keramik','Material Komposit','Korosi','Nanomaterial','Metalografi','Uji Mekanik','Pemrosesan Material']),
        (25, 'AR', ARRAY['Studio Arsitektur','Maket Arsitektur','Teknologi Bangunan','Arsitektur Digital','Lingkungan Binaan','Struktur Bangunan','Material Arsitektur','Kota dan Permukiman','Visual Desain','Konservasi Bangunan']),
        (26, 'PL', ARRAY['Studio Perencanaan','Perancangan Kota','Sistem Transportasi','GIS Perkotaan','Perumahan','Pengembangan Wilayah','Infrastruktur Kota','Ekonomi Wilayah','Lingkungan Kota','Kebijakan Ruang']),
        (27, 'GD', ARRAY['Geodesi Satelit','Fotogrametri','Sistem Informasi Geo','Survei Pemetaan','Hidrografi','Penginderaan Jauh','Kartografi','Geomatika','GNSS','Kadaster']),
        (28, 'ME', ARRAY['Cuaca dan Iklim','Observasi Atmosfer','Meteorologi Sinoptik','Klimatologi','Radar Cuaca','Pemodelan Atmosfer','Hidrometeorologi','Agrometeorologi','Instrumen Cuaca','Prediksi Cuaca']),
        (29, 'MB', ARRAY['Strategi Bisnis','Keuangan','Pemasaran','Manajemen Operasi','Sumber Daya Manusia','Analitik Bisnis','Kepemimpinan','Riset Konsumen','Bisnis Digital','Simulasi Manajemen']),
        (30, 'KWU', ARRAY['Inkubator Bisnis','Pengembangan Produk','Model Bisnis','Riset Pasar','Startup Digital','Keuangan Wirausaha','Social Enterprise','Design Thinking','Pitching Bisnis','Prototipe Bisnis'])
), expanded AS (
    SELECT t.id_prodi, t.kode_prodi, u.tema, u.nomor
    FROM themes t
    CROSS JOIN LATERAL unnest(t.daftar) WITH ORDINALITY AS u(tema, nomor)
)
SELECT
    id_prodi,
    kode_prodi,
    tema,
    nomor,
    'DMY-' || kode_prodi || '-' || lpad(nomor::text, 2, '0') AS kode,
    left(CASE
        WHEN nomor <= 6 THEN 'Lab ' || tema
        WHEN nomor <= 8 THEN 'Studio ' || tema
        WHEN nomor = 9 THEN 'Workshop ' || tema
        ELSE 'Kelas ' || tema
    END, 26) || ' ' || kode_prodi AS nama_ruangan
FROM expanded;

DO $validate$
DECLARE
    planned integer;
BEGIN
    SELECT count(*) INTO planned FROM room_plan;
    IF planned <> 300 THEN
        RAISE EXCEPTION 'Rencana ruangan harus 300, ditemukan %', planned;
    END IF;
    IF EXISTS (SELECT 1 FROM room_plan WHERE length(kode) > 20 OR length(nama_ruangan) > 30) THEN
        RAISE EXCEPTION 'Kode atau nama ruangan melebihi batas kolom';
    END IF;
    IF EXISTS (SELECT 1 FROM room_plan GROUP BY kode HAVING count(*) > 1)
       OR EXISTS (SELECT 1 FROM room_plan GROUP BY nama_ruangan HAVING count(*) > 1) THEN
        RAISE EXCEPTION 'Rencana berisi kode atau nama ruangan duplikat';
    END IF;
    IF EXISTS (
        SELECT 1 FROM room_plan p
        JOIN public.m_ruangan r ON r.kode = p.kode OR r.nama_ruangan = p.nama_ruangan
    ) THEN
        RAISE EXCEPTION 'Kode atau nama ruangan sudah ada pada m_ruangan';
    END IF;
END
$validate$;

INSERT INTO public.m_ruangan (
    id_gedung, kode, nama_ruangan, id_jenis_ruangan, luas,
    kapasitas, kapasitas_ujian, is_active, info, created_at, updated_at
)
SELECT
    (ARRAY[1, 3, 4, 5])[1 + ((id_prodi - 1) % 4)],
    kode,
    nama_ruangan,
    CASE WHEN nomor <= 6 THEN 2 ELSE 1 END,
    CASE WHEN nomor <= 6 THEN 48 + ((id_prodi + nomor) % 5) * 8 ELSE 56 + ((id_prodi + nomor) % 6) * 8 END,
    CASE WHEN nomor <= 6 THEN 24 + ((id_prodi + nomor) % 4) * 4 ELSE 32 + ((id_prodi + nomor) % 5) * 4 END,
    CASE WHEN nomor <= 6 THEN 12 + ((id_prodi + nomor) % 4) * 2 ELSE 16 + ((id_prodi + nomor) % 5) * 2 END,
    true,
    jsonb_build_object(
        'source', 'dummy_ruangan_tematik_20260712',
        'id_prodi', id_prodi,
        'kode_prodi', kode_prodi,
        'tema', tema
    ),
    now(),
    now()
FROM room_plan
ORDER BY id_prodi, nomor;

DO $verify$
DECLARE
    inserted integer;
    prodi_count integer;
BEGIN
    SELECT count(*), count(DISTINCT (info->>'id_prodi')::integer)
    INTO inserted, prodi_count
    FROM public.m_ruangan
    WHERE info->>'source' = 'dummy_ruangan_tematik_20260712';

    IF inserted <> 300 OR prodi_count <> 30 THEN
        RAISE EXCEPTION 'Verifikasi gagal: % ruangan untuk % prodi', inserted, prodi_count;
    END IF;
END
$verify$;

COMMIT;
