# Analisis dan Rancangan Framework Survey Generik SmartKampus

## 1. Tujuan dan batas lingkup

Framework Survey menyediakan instrumen yang dapat dipakai ulang untuk mengukur target capaian tertentu di lingkungan kampus. Responden dapat berasal dari mahasiswa, dosen, tenaga kependidikan, alumni, pendaftar, orang tua, mitra, masyarakat, atau objek individu lain yang belum memiliki akun SmartKampus.

Hasil tahap ini mencakup:

- analisis domain dan integrasi dengan sistem existing;
- rancangan lifecycle, akses, privasi, pengukuran, API candidate, dan model data;
- integrasi dengan bank soal LMS melalui kategori khusus `survey`;
- candidate DDL PostgreSQL yang siap dieksekusi setelah keputusan pada bagian 16 disetujui.

Tahap ini belum mengimplementasikan modul Laravel, endpoint, UI, permission IAM, notifikasi, atau menjalankan DDL pada database.

## 2. Temuan sistem existing

| Area | Temuan | Implikasi rancangan |
|---|---|---|
| Arsitektur | Laravel modular monolith pada `app/Modules/{Module}` | Survey direkomendasikan sebagai modul bisnis baru `Survey`, bukan fitur di dalam controller LMS. |
| Sumber data | PostgreSQL adalah source of truth | Definisi, distribusi, jawaban, skor, dan hasil pengukuran disimpan relasional. |
| Identitas internal | `iam_users.id` adalah integer; pemetaan orang ada di `iam_users_mapping` | Responden login ditautkan ke IAM; mahasiswa/dosen dapat diselesaikan melalui mapping existing. |
| Individu kampus | `mahasiswa.id` dan `dosen_staff.id` tersedia | Materialisasi peserta dapat menyimpan `subject_type` dan `subject_key` tanpa menyalin biodata utama. |
| Bank soal | `lms_question` reusable, tetapi belum mempunyai tabel kategori | Ditambah master kategori dan mapping many-to-many; kategori `survey` di-seed. |
| Tipe soal | `single_choice`, `multiple_choice`, `true_false`, `short_answer`, `essay` | Likert/rating direpresentasikan sebagai `single_choice`; nilai opsi memakai `score_percentage`. Tidak perlu mengubah enum existing. |
| Opsi soal | `lms_question_option.score_percentage` mendukung nilai -100 sampai 100 | Skor survey dapat dinormalisasi menjadi indeks persentase. |
| Versioning LMS | Quiz sudah memakai question/option snapshot | Survey juga wajib snapshot saat versi instrumen dipublikasikan agar hasil historis stabil. |
| Audit | IAM audit/security dan `X-Request-Id` sudah tersedia | Mutasi penting diaudit; isi jawaban dan token undangan tidak ditulis ke audit log. |
| Runtime | Redis/queue/Reverb tersedia | Dipakai untuk rate limit, idempotency, undangan/notifikasi after-commit, dan progress realtime; bukan sumber kebenaran. |

## 3. Prinsip desain

1. **Instrumen terpisah dari pelaksanaan.** Instrumen mendefinisikan pertanyaan; campaign menentukan periode, audiens, privasi, dan target.
2. **Versi published bersifat immutable.** Perubahan pertanyaan menghasilkan versi baru.
3. **Bank soal tetap menjadi sumber authoring.** Survey menyimpan snapshot teks, tipe, metadata, opsi, dan skor ketika dipublikasikan.
4. **Identitas tidak dipaksakan.** Responden internal dapat terhubung ke IAM, sedangkan masyarakat/individu lain dapat memakai undangan token-hash atau public link.
5. **Anonimitas adalah kebijakan data, bukan hanya tampilan UI.** Pada mode `anonymous`, response tidak menyimpan `participant_id`.
6. **Pengukuran reproducible.** Target, cutoff, filter, jumlah sampel, nilai aktual, dan status capaian disimpan per measurement run.
7. **Tidak ada jawaban dalam JSON besar tunggal.** Jawaban dan opsi terpilih dinormalisasi agar dapat dianalisis dan divalidasi.

## 4. Terminologi domain

| Istilah | Arti |
|---|---|
| Instrument | Template survey yang reusable, misalnya Evaluasi Layanan Akademik. |
| Instrument version | Versi immutable dari instrument yang berisi snapshot pertanyaan dan dimensi. |
| Dimension | Aspek capaian yang diukur, misalnya Kecepatan, Kejelasan, dan Keramahan. |
| Campaign | Pelaksanaan survey pada periode dan audiens tertentu. |
| Audience | Kelompok sasaran campaign, misalnya mahasiswa aktif Prodi X atau masyarakat umum. |
| Participant | Individu yang dimaterialisasi sebagai target/undangan campaign. |
| Response | Satu pengerjaan survey. |
| Target | Ambang capaian, misalnya indeks kepuasan >= 80. |
| Measurement run | Perhitungan hasil pada cutoff dan filter tertentu. |

## 5. Contoh penggunaan di kampus

- indeks kepuasan mahasiswa terhadap layanan akademik;
- evaluasi pembelajaran oleh mahasiswa terhadap perkuliahan/dosen;
- kepuasan dosen terhadap layanan penelitian dan sarana;
- tracer study alumni;
- kepuasan mitra magang/industri;
- survei persepsi masyarakat terhadap layanan atau reputasi kampus;
- evaluasi kegiatan, pelatihan, PMB, perpustakaan, laboratorium, dan layanan digital;
- pengukuran target strategis dengan dimensi dan indikator yang dapat berubah per versi.

Framework tidak menyimpan objek yang dinilai secara khusus. Konteks seperti `course_offering`, `lecturer`, `unit_kerja`, `event`, atau objek lain disimpan sebagai pasangan `context_type` + `context_key` pada campaign. Service aplikasi wajib mengizinkan hanya tipe konteks yang terdaftar, bukan menerima nama tabel/query bebas dari client.

## 6. Integrasi bank soal LMS

### 6.1 Struktur kategori

DDL menambah:

- `lms_question_category`: master kategori hierarkis;
- `lms_question_category_item`: mapping many-to-many pertanyaan ke kategori;
- seed kategori root `survey`.

Many-to-many dipilih agar satu pertanyaan dapat tetap dikelompokkan berdasarkan domain, misalnya `survey`, `layanan-akademik`, dan `kepuasan`, tanpa menduplikasi soal.

### 6.2 Konvensi authoring survey

| Bentuk pertanyaan | Tipe bank soal | Penyimpanan nilai |
|---|---|---|
| Likert/rating 1-5 | `single_choice` | Opsi dipetakan ke `score_percentage`, contoh 0, 25, 50, 75, 100. |
| Pilihan tunggal nominal | `single_choice` | `score_percentage` boleh NULL jika tidak dinilai. |
| Pilihan ganda | `multiple_choice` | Setiap pilihan dapat mempunyai kontribusi skor. |
| Ya/tidak | `true_false` | Dua opsi dengan skor sesuai definisi. |
| Isian singkat/numerik | `short_answer` | Jawaban disimpan pada scalar text/numeric; aturan input berada di metadata snapshot. |
| Uraian | `essay` | Tidak otomatis menjadi indeks kecuali ada proses penilaian lanjutan. |

Metadata survey candidate pada `lms_question.metadata`:

```json
{
  "survey": {
    "scale_code": "likert_5",
    "input_kind": "choice",
    "allow_not_applicable": true,
    "positive_threshold": 75,
    "data_classification": "internal"
  }
}
```

Server tetap memvalidasi struktur metadata. Metadata tidak boleh dipakai untuk menyimpan token, credential, atau PII responden.

### 6.3 Snapshot dan perubahan soal

Saat versi instrument dipublikasikan, service menyalin data dari `lms_question` dan `lms_question_option` ke `survey_version_question` dan `survey_version_question_option`. Setelah itu:

- pertanyaan/opsi snapshot tidak boleh diedit;
- perubahan bank soal tidak memengaruhi campaign yang sudah dibuat;
- hard delete soal sumber dibatasi selama masih dirujuk versi survey;
- soft delete/arsip pada bank soal tetap diperbolehkan sesuai policy existing;
- campaign hanya boleh memakai versi berstatus `published`.

## 7. Lifecycle

### Instrument version

```text
draft -> published -> retired
  |
  +-> draft baru sebagai version_no berikutnya
```

- Hanya `draft` yang dapat diubah.
- Publish harus memvalidasi minimal satu pertanyaan, urutan unik, opsi lengkap, skor valid, dan total bobot dimensi.
- `published` tidak kembali menjadi draft.

### Campaign

```text
draft -> scheduled -> active -> closed
  |          |          |
  +----------+----------+-> cancelled
```

- `draft`: konfigurasi masih dapat diubah.
- `scheduled`: siap aktif pada `opens_at`.
- `active`: menerima response.
- `closed`: tidak menerima perubahan jawaban dan dapat dihitung final.
- `cancelled`: terminal; response yang sudah ada tetap dipertahankan untuk audit sesuai kebijakan retensi.

### Response

```text
in_progress -> submitted
     |             |
     +-------------+-> invalidated
```

- Autosave memperbarui `last_saved_at` dan `row_version` dengan optimistic locking.
- Setelah `submitted`, jawaban immutable bagi responden.
- `invalidated` hanya dilakukan actor berwenang dengan alasan dan audit event; data tidak dihapus.

## 8. Audiens, peserta, dan identitas

`survey_campaign_audience` mendefinisikan kelompok. `selection_mode`:

- `all`: seluruh individu dari source yang disetujui;
- `filter`: individu hasil kriteria allowlisted pada `criteria` JSON;
- `list`: daftar individu yang diimpor/dipilih;
- `public`: tidak mematerialisasi peserta, cocok untuk masyarakat umum.

`survey_participant` adalah materialisasi individu dalam satu campaign:

- `iam_user_id` untuk akun internal;
- `subject_type` + `subject_key` untuk objek individu, misalnya `mahasiswa:123`, `dosen_staff:45`, atau referensi registry eksternal;
- `contact_hash` untuk deduplikasi tanpa menyimpan email/nomor telepon mentah;
- `invitation_token_hash` untuk undangan; token mentah hanya diberikan sekali dan tidak disimpan/log;
- `profile_snapshot` hanya berisi atribut segmentasi minimum yang dibutuhkan, misalnya prodi, angkatan, unit, atau kategori responden.

Tidak ada foreign key polymorphic ke tabel sumber. Integritas sumber diverifikasi Application service ketika peserta dimaterialisasi. Keputusan ini memungkinkan objek individu baru tanpa migrasi tabel, tetapi memerlukan registry `subject_type` yang ketat di kode.

## 9. Privasi dan mode akses

| Mode | Hubungan response ke peserta | Kegunaan |
|---|---|---|
| `identified` | Disimpan | Follow-up individual dan survey operasional. |
| `confidential` | Disimpan, tetapi hanya role terbatas yang boleh melihat identitas | Analisis tersegmentasi dengan perlindungan identitas. |
| `anonymous` | Tidak disimpan | Survey sensitif; redemption undangan dan response dipisahkan. |

`access_mode` dapat berupa `invitation`, `public`, atau `mixed`. Public anonymous tidak dapat menjamin satu orang satu response tanpa autentikasi atau identitas tambahan. Baseline pengamanan adalah rate limit, CAPTCHA pada edge/frontend bila tersedia, idempotency key, batas periode, serta anomaly detection; fingerprint perangkat tidak disimpan pada rancangan awal karena risiko privasi.

Hasil per segmen hanya boleh ditampilkan jika `sample_size >= min_sample_size` campaign. Nilai default candidate adalah 5, tetapi kebijakan kampus dapat menetapkan 10 untuk survey sensitif.

## 10. Model pengukuran capaian

### Skor jawaban

- Opsi bernilai mengambil `score_percentage` snapshot.
- Pertanyaan `reverse_scored=true` ditransformasi menjadi `100 - score` untuk skala 0..100.
- Pilihan ganda mengikuti `aggregation_method` metadata (`sum_capped`, `average`, atau formula allowlisted).
- Pertanyaan tanpa nilai tetap dihitung sebagai data kualitatif, bukan dipaksa bernilai nol.
- Skor response per dimensi disimpan di `survey_response_score` pada submit.

### Metric target

`survey_campaign_target.metric` mendukung:

- `mean_score`: rata-rata skor;
- `index_percentage`: indeks berbobot 0..100;
- `positive_response_rate`: persentase jawaban di atas `positive_threshold`;
- `response_rate`: submitted participant dibanding peserta eligible;
- `nps`: promoter dikurangi detractor;
- `custom`: formula bernama yang di-allowlist dalam aplikasi; bukan SQL bebas.

Operator pembanding: `gte`, `lte`, `eq`, dan `between`. Contoh:

| Target | Metric | Operator | Nilai |
|---|---|---|---:|
| Indeks kepuasan akademik | `index_percentage` | `gte` | 80 |
| Response rate mahasiswa | `response_rate` | `gte` | 60 |
| Keluhan negatif | `positive_response_rate` pada pertanyaan reverse | `lte` | 10 |

`survey_measurement_run` menyimpan cutoff dan filter. `survey_measurement_result` menyimpan hasil keseluruhan atau segmentasi, ukuran sampel, nilai aktual, target snapshot, persentase capaian, dan status achieved. Dengan demikian laporan dapat direproduksi walaupun target campaign kemudian dikoreksi sebelum ditutup.

## 11. Model data

| Tabel | Tanggung jawab |
|---|---|
| `lms_question_category` | Master kategori bank soal. |
| `lms_question_category_item` | Mapping pertanyaan ke kategori; seed `survey`. |
| `survey_instrument` | Identitas template survey. |
| `survey_instrument_version` | Versi dan lifecycle instrumen. |
| `survey_dimension` | Dimensi/aspek pengukuran per versi. |
| `survey_version_question` | Assignment dan snapshot pertanyaan bank soal. |
| `survey_version_question_option` | Snapshot opsi dan nilai. |
| `survey_campaign` | Pelaksanaan survey, periode, konteks, akses, dan privasi. |
| `survey_campaign_audience` | Definisi kelompok sasaran. |
| `survey_participant` | Materialisasi individu/undangan campaign. |
| `survey_campaign_target` | Ambang target capaian per campaign/dimensi. |
| `survey_response` | Aggregate pengerjaan survey. |
| `survey_answer` | Jawaban scalar atau anchor untuk jawaban pilihan. |
| `survey_answer_option` | Opsi yang dipilih, termasuk multiple choice. |
| `survey_response_score` | Skor keseluruhan/dimensi yang dibekukan saat submit. |
| `survey_measurement_run` | Eksekusi kalkulasi hasil. |
| `survey_measurement_result` | Hasil target keseluruhan atau per segmen. |

DDL lengkap: [survey-framework-postgresql.sql](./survey-framework-postgresql.sql). Rollback: [survey-framework-postgresql-down.sql](./survey-framework-postgresql-down.sql).

## 12. Candidate API dan permission

Endpoint tetap versionless di bawah `api/survey`. Ini adalah contract candidate, bukan implementasi pada tahap ini.

| Kelompok | Candidate action | Permission |
|---|---|---|
| Bank soal | kelola kategori dan assignment kategori survey | `lms.assessment.question.manage_categories` |
| Instrument | list/detail/create/update/publish/retire/version clone | `survey.instruments.*` |
| Campaign | list/detail/create/update/schedule/activate/close/cancel | `survey.campaigns.*` |
| Audience | preview/materialize/import/revoke invitation | `survey.audiences.*` |
| Respondent | resolve invitation, start, autosave, submit | public token policy atau `survey.responses.fill` |
| Response admin | list/detail/invalidate/export | `survey.responses.*` dengan privacy scope |
| Measurement | run/status/result/export | `survey.measurements.*` |

Aturan penting:

- endpoint respondent mengambil identitas dari token/auth context, bukan `iam_user_id` bebas;
- response confidential/anonymous tidak pernah mengembalikan identitas ke analyst biasa;
- export raw response memerlukan permission terpisah dan audit;
- endpoint public memakai rate limit, token hash comparison, dan idempotency;
- permission backend dan access scope wajib; menu frontend bukan authorization.

## 13. Transaction, concurrency, audit, dan async

- Publish version: validasi + copy question/option snapshot + perubahan status dalam satu transaksi.
- Materialize audience/import participant: batch transaction dengan unique constraints dan laporan reject per baris.
- Start response: conditional insert/lock participant untuk mencegah attempt melebihi batas.
- Autosave: upsert jawaban + opsi dan increment `row_version` dalam transaksi.
- Submit: validasi required answer, hitung score, ubah status, dan simpan response score atomik.
- Measurement: job async membaca response submitted pada `cutoff_at`, lalu menulis run/result; retry harus idempotent.
- Undangan, reminder, export, dan broadcast dikirim after-commit.
- IAM audit mencatat publish, perubahan lifecycle campaign, import/materialisasi, invalidasi, export, dan measurement run. Isi jawaban, contact, dan token tidak masuk payload audit.
- Redis dapat menyimpan rate limit, idempotency, lock, dan progress job; PostgreSQL tetap source of truth.
- MongoDB hanya mengikuti detail audit existing, bukan menyimpan response utama.
- S3 hanya diperlukan jika fase lanjut menambahkan pertanyaan upload file; MVP DDL ini tidak mengaktifkan tipe upload.

## 14. Dampak implementasi

| Area | Dampak |
|---|---|
| Backend | Modul baru `app/Modules/Survey` dengan Application/Domain/Infrastructure/Presentation dan provider aktif. |
| LMS | Model/repository/request bank soal diperluas untuk kategori dan facets kategori. |
| PostgreSQL | 17 tabel baru termasuk 2 tabel kategori LMS, constraint, index, seed kategori. |
| IAM | Permission, route binding, scope data, dan menu operator/mahasiswa/dosen. |
| Frontend | Instrument builder, campaign manager, audience preview, respondent form, dan dashboard capaian. |
| Queue | Materialisasi audiens besar, undangan/reminder, measurement, dan export. |
| Redis | Rate limiting, idempotency, locks, progress; opsional cache dashboard. |
| Audit | Event penting dan export raw data; jawaban tidak ditulis ke audit. |
| OpenAPI/test | Contract seluruh endpoint, policy/privacy tests, lifecycle, scoring, concurrency, dan query analytics. |

Candidate struktur file implementasi:

```text
app/Modules/Survey/
  Application/{Actions,DTO,Queries,Services,Jobs}
  Domain/{Contracts,Policies,Services}
  Infrastructure/{Eloquent,Migrations,Repositories,SurveyServiceProvider.php}
  Presentation/{Http,Routes}
tests/Modules/Survey/{Feature,Unit,Policy,Architecture}
```

## 15. Acceptance criteria

- Pertanyaan survey hanya dapat dipilih dari bank soal yang mempunyai kategori `survey` dan status sesuai policy publish.
- Campaign hanya dapat memakai versi instrument published dan snapshot tidak berubah setelah publish.
- Mahasiswa, dosen, masyarakat, dan tipe individu lain dapat direpresentasikan tanpa menyalin master biodata.
- Mode identified/confidential/anonymous menghasilkan perilaku linkage yang berbeda dan teruji.
- Token undangan, access code, dan contact hanya disimpan sebagai hash.
- Satu response tidak dapat menjawab pertanyaan dari versi instrument lain; composite FK DDL menolaknya.
- Opsi terpilih harus berasal dari pertanyaan yang sama; composite FK DDL menolaknya.
- Target dapat dihitung keseluruhan atau per dimensi/segmen dengan minimum sample size.
- Submitted response tidak diedit melalui endpoint responden dan invalidasi tidak menghapus data.
- Semua mutasi sensitif memakai transaction, audit, request ID, permission, dan scope.

## 16. Keputusan yang perlu dikonfirmasi

Rancangan dan DDL memakai rekomendasi pada kolom **Default candidate** agar pekerjaan dapat dilanjutkan tanpa menggantung. Mohon konfirmasi sebelum implementasi aplikasi atau eksekusi produksi.

| No | Keputusan | Default candidate | Dampak jika berbeda |
|---:|---|---|---|
| 1 | Batas modul | Modul `Survey` mandiri; hanya kategori/authoring soal berada di LMS | Jika Survey dimasukkan ke LMS, route, permission, ownership tabel, dan provider berubah. |
| 2 | Akses masyarakat | Public dan invitation sama-sama didukung | Jika wajib akun/OTP, flow participant dan rate limit dapat disederhanakan tetapi jangkauan publik berkurang. |
| 3 | Privasi default | `confidential`; campaign dapat memilih identified/anonymous sebelum aktif | Jika anonim wajib, segmentasi dan follow-up individual dibatasi. |
| 4 | Referensi individu generik | `subject_type` + `subject_key`, divalidasi registry aplikasi | Jika harus FK penuh, perlu tabel khusus untuk setiap tipe individu baru. |
| 5 | Skala capaian | Indeks 0..100 dari `score_percentage`, weighted percentage | Jika memakai skor asli 1..5 atau formula institusi, aturan snapshot/scoring harus disesuaikan. |
| 6 | Duplikasi public anonymous | Best-effort (rate limit/idempotency), bukan jaminan satu orang satu response | Jaminan kuat membutuhkan login, OTP, atau identifier dan mengurangi anonimitas. |
| 7 | Minimum sample | 5 untuk menyembunyikan hasil segmen kecil | Untuk survey sensitif direkomendasikan 10 atau mengikuti kebijakan privasi kampus. |
| 8 | Retensi | Response tidak di-hard-delete; retensi/anonymization dijalankan oleh policy terpisah | Jika ada batas retensi wajib, perlu jadwal purge/anonymization dan legal hold. |
| 9 | Tipe pertanyaan MVP | Tipe existing LMS; rating/Likert sebagai single choice; belum ada matrix/file upload | Matrix/file upload memerlukan enum/contract, tabel file, UI, dan validasi tambahan. |

## 17. Verifikasi dan rollout

Sebelum migrasi:

1. verifikasi tipe dan FK `iam_users`, `lms_question`, `lms_question_option`, `m_unit_kerja` pada database target;
2. jalankan DDL pada database clone/staging;
3. verifikasi jumlah tabel/index/constraint dan seed kategori `survey`;
4. implementasikan aplikasi dan test sebelum mengaktifkan campaign pertama;
5. rollout bertahap: bank category -> instrument builder -> internal invitation -> public access -> measurement/export.

Candidate command:

```bash
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f backend/docs/survey/survey-framework-postgresql.sql
podman exec superapps-kampus php artisan migrate:status --database=pgsql
podman exec superapps-kampus php artisan route:list --path=api/survey
podman exec superapps-kampus php artisan iam:permissions:sync
podman exec superapps-kampus php artisan test tests/Modules/Survey
```

Rollback schema harus dilakukan hanya sebelum data produksi dipakai. Urutan tersedia pada file down; rollback menghapus seluruh definisi, response, dan hasil survey, tetapi tidak menghapus soal pada `lms_question`.
