# Dokumentasi Artisan Custom Repo

Dokumen ini merangkum seluruh command Artisan non-bawaan Laravel yang source-nya ada di repo ini, termasuk package lokal `superapps-openapi-generator`.

Semua contoh di bawah mengikuti aturan runtime project ini:

```bash
podman exec superapps-kampus php artisan <command>
```

Untuk melihat bantuan paling mutakhir dari sebuah command, gunakan:

```bash
podman exec superapps-kampus php artisan help <command>
```

## Ringkasan Kelompok Command

- `core:*`: scaffolding, generator, patching, reset, background worker, dan copy data.
- `iam:*`: sinkronisasi route/permission, cache IAM, dan bootstrap akun super admin.
- `shared:*`: pipeline dokumen bersama, sinkronisasi chunk, storage folder, dan similarity search.

## Core Commands

### `core:background:start`

Menjalankan background stack bersama untuk queue worker atau Horizon dan scheduler loop.

Contoh:

```bash
podman exec superapps-kampus php artisan core:background:start --dry-run
podman exec superapps-kampus php artisan core:background:start --horizon
podman exec superapps-kampus php artisan core:background:start --queue-worker --queue=default,notifications --tries=3 --timeout=120
podman exec superapps-kampus php artisan core:background:start --scheduler-only
```

### `core:data:copy-beasiswa-penerima`

Menyalin `beasiswa_penerima` dan `beasiswa_penerima_komponen` dari database source `siakad_unfari` ke database aktif.

Contoh:

```bash
podman exec superapps-kampus php artisan core:data:copy-beasiswa-penerima --dry-run
podman exec superapps-kampus php artisan core:data:copy-beasiswa-penerima --chunk=500 --force
podman exec superapps-kampus php artisan core:data:copy-beasiswa-penerima --source-host=pgdb --source-port=5432 --source-database=siakad_unfari --source-username=postgres --source-password=rahasia --chunk=1000 --force
```

### `core:data:copy-mahasiswa`

Sinkronisasi data mahasiswa beserta master referensi wajib dan child operasional dari source ke database aktif.

Contoh:

```bash
podman exec superapps-kampus php artisan core:data:copy-mahasiswa --dry-run
podman exec superapps-kampus php artisan core:data:copy-mahasiswa --chunk=2000
podman exec superapps-kampus php artisan core:data:copy-mahasiswa --source-host=pgdb --source-port=5432 --source-database=siakad_unfari --source-username=postgres --source-password=rahasia --chunk=1000
```

### `core:data:copy-mahasiswa-biaya-kuliah`

Menyalin `mahasiswa_biaya_kuliah` dari source ke database aktif dengan mapping mahasiswa via `nim`.

Contoh:

```bash
podman exec superapps-kampus php artisan core:data:copy-mahasiswa-biaya-kuliah --dry-run
podman exec superapps-kampus php artisan core:data:copy-mahasiswa-biaya-kuliah --chunk=500 --force
podman exec superapps-kampus php artisan core:data:copy-mahasiswa-biaya-kuliah --source-host=pgdb --source-port=5432 --source-database=siakad_unfari --source-username=postgres --source-password=rahasia --chunk=1000 --force
```

### `core:data:copy-mahasiswa-pembayaran`

Menyalin `mahasiswa_biaya_pembayaran` dan `mahasiswa_biaya_pembayaran_kombi` ke database aktif.

Contoh:

```bash
podman exec superapps-kampus php artisan core:data:copy-mahasiswa-pembayaran --dry-run
podman exec superapps-kampus php artisan core:data:copy-mahasiswa-pembayaran --chunk=500 --force
podman exec superapps-kampus php artisan core:data:copy-mahasiswa-pembayaran --source-host=pgdb --source-port=5432 --source-database=siakad_unfari --source-username=postgres --source-password=rahasia --chunk=1000 --force
```

### `core:data:normalize-tahun-akademik-ids`

Menormalkan `id` pada `m_tahun_akademik` sesuai urutan tahun dan jenis semester, lalu menyimpan histori mapping.

Contoh:

```bash
podman exec superapps-kampus php artisan core:data:normalize-tahun-akademik-ids --dry-run
podman exec superapps-kampus php artisan core:data:normalize-tahun-akademik-ids --force
podman exec superapps-kampus php artisan core:data:normalize-tahun-akademik-ids --force --rebuild-mapping
```

### `core:eloquent:patch-fillable`

Mem-patch model Eloquent dalam satu modul agar memakai `$fillable` berbasis schema dan menghapus pola `$guarded`.

Contoh:

```bash
podman exec superapps-kampus php artisan core:eloquent:patch-fillable Keuangan --dry-run
podman exec superapps-kampus php artisan core:eloquent:patch-fillable Keuangan --connection=pgsql
```

### `core:module:addlabel`

Menambahkan accessor `label` dan append `label` pada model Eloquent beserta resource pasangannya.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:addlabel --tabel=m_perguruan_tinggi --field=kode-nama_pt --dry-run
podman exec superapps-kampus php artisan core:module:addlabel --tabel=m_perguruan_tinggi --field=kode-nama_pt
```

### `core:module:clean`

Membuat backup ZIP lalu menghapus satu modul target dan provider registrasinya.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:clean Keuangan --dry-run
podman exec superapps-kampus php artisan core:module:clean Keuangan --force
```

### `core:module:cleanrules`

Mengubah empat rule `prohibited` hasil scaffold v4 menjadi comment pada FormRequest store/update dalam satu modul.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:cleanrules Keuangan --dry-run
podman exec superapps-kampus php artisan core:module:cleanrules Keuangan
```

### `core:module:db-objects:list`

Membaca object PostgreSQL non-Eloquent seperti function, procedure, dan trigger, lalu menyimpan daftar TXT dan manifest JSON.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:db-objects:list Keuangan --folder=Beasiswa --connection=pgsql
podman exec superapps-kampus php artisan core:module:db-objects:list Keuangan --folder=Tagihan --schema=public --only=function,trigger --out=storage/app/db-objects --force
```

### `core:module:db-objects:migrate`

Membuat migration untuk function, procedure, dan trigger berdasarkan manifest hasil `core:module:db-objects:list`.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:db-objects:migrate Keuangan --folder=Beasiswa --from-list=storage/app/db-objects --dry-run
podman exec superapps-kampus php artisan core:module:db-objects:migrate Keuangan --folder=Beasiswa --from-list=storage/app/db-objects --numbers=1,2,5-8 --schema=public --force
```

### `core:module:docsapi`

Generate atau update dokumentasi OpenAPI per modul, semua modul, atau merged spec.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:docsapi Keuangan --dry-run
podman exec superapps-kampus php artisan core:module:docsapi Keuangan --format=json --output=storage/api-docs --update
podman exec superapps-kampus php artisan core:module:docsapi --all --format=yaml
podman exec superapps-kampus php artisan core:module:docsapi --merge --format=json --fail-on-missing-request --fail-on-missing-resource
```

### `core:module:eloquent`

Generate model Eloquent saja berbasis metadata generator lama.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:eloquent Keuangan --table=m_beasiswa --folder=Beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:eloquent Keuangan --table=m_beasiswa --table=beasiswa_penerima --folder=Beasiswa --connection=pgsql --force
```

### `core:module:eloquent:count`

Menghitung jumlah model Eloquent di repo berdasarkan parsing statis file PHP.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:eloquent:count
podman exec superapps-kampus php artisan core:module:eloquent:count --path=app/Modules/Keuangan
podman exec superapps-kampus php artisan core:module:eloquent:count --json
```

### `core:module:eloquent:regenerate`

Regenerate seluruh model Eloquent existing dalam satu modul memakai kontrak generator v4 non-interactive.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:eloquent:regenerate Keuangan --dry-run
podman exec superapps-kampus php artisan core:module:eloquent:regenerate Keuangan --connection=pgsql
```

### `core:module:eloquentv4`

Generate model Eloquent v4 dengan auto-resolve dependency relasi yang belum punya model.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:eloquentv4 Keuangan --table=m_beasiswa --folder=Beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:eloquentv4 Keuangan --table=m_beasiswa --table=beasiswa_penerima --folder=Beasiswa --interactive=0 --connection=pgsql --force
```

### `core:module:readmodel`

Generate scaffold readmodel incremental untuk endpoint report, analytic, atau dashboard.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:readmodel Keuangan --table=v_dashboard_beasiswa --route=dashboard/statistik-beasiswa --folder=Dashboard --file=Charts --dry-run
podman exec superapps-kampus php artisan core:module:readmodel Keuangan --table=v_dashboard_beasiswa --route=dashboard/statistik-beasiswa --folder=Dashboard --file=Charts --mode=incremental --replace --connection=pgsql --force
```

### `core:module:migrationv4`

Generate migration untuk seluruh tabel, view, dan materialized view yang memiliki model Eloquent di sebuah modul. Migration tabel memakai renderer yang sama dengan `scaffoldv4`, tabel diurutkan berdasarkan dependency foreign key, sedangkan SQL view diambil dari definisi PostgreSQL aktif.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:migrationv4 LMS --dry-run
podman exec superapps-kampus php artisan core:module:migrationv4 LMS --connection=pgsql --schema=public --force
```

Tanpa `--force`, migration dengan nama object yang sama akan dilewati. Model yang menunjuk tabel atau view yang tidak ditemukan membuat command gagal agar migration tidak dihasilkan dari asumsi schema.

### `core:module:reset`

Mereset artefak scaffold untuk kombinasi modul, tabel, route, dan folder tertentu.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:reset Keuangan --table=beasiswa_penerima --route=beasiswa/penerima --folder=Beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:reset Keuangan --table=beasiswa_penerima --route=beasiswa/penerima --folder=Beasiswa --connection=pgsql --force
```

### `core:module:reset-features`

Mereset seluruh artefak scaffold pada satu folder feature modul.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:reset-features Keuangan/Beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:reset-features Keuangan/Beasiswa
```

### `core:module:scaffold`

Generate scaffold modul + CRUD generator versi awal.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:scaffold Keuangan m_beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:scaffold Keuangan m_beasiswa beasiswa_penerima --mode=incremental --validation=on --bulk=1 --connection=pgsql --force
```

### `core:module:scaffold-v2`

Generate scaffold CRUD v2 dengan dukungan pola subresource.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:scaffold-v2 Keuangan beasiswa_penerima --dry-run
podman exec superapps-kampus php artisan core:module:scaffold-v2 Keuangan beasiswa_penerima --subresource=1 --parent=m_beasiswa --mode=incremental --validation=on --bulk=1 --connection=pgsql --force
```

### `core:module:scaffold:fresh`

Membuat backup ZIP lalu menghapus seluruh modul selain IAM.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:scaffold:fresh --dry-run
podman exec superapps-kampus php artisan core:module:scaffold:fresh --force
```

### `core:module:scaffoldv3`

Generate CRUD scaffold v3 dengan route custom, folder custom, action custom, dan status action.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:scaffoldv3 Keuangan --table=beasiswa_penerima --route=beasiswa/penerima --folder=Beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:scaffoldv3 Keuangan --table=beasiswa_penerima --route=beasiswa/penerima --folder=Beasiswa --mode=incremental --validation=on --bulk=1 --action=index,store,update,destroy --status=draft,approve --connection=pgsql --force
```

### `core:module:scaffoldv4`

Generate CRUD scaffold v4 dengan auto-resolve dependency relasi yang belum punya model.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:scaffoldv4 Keuangan --table=beasiswa_penerima --route=beasiswa/penerima --folder=Beasiswa --dry-run
podman exec superapps-kampus php artisan core:module:scaffoldv4 Keuangan --table=beasiswa_penerima --route=beasiswa/penerima --folder=Beasiswa --mode=incremental --validation=on --bulk=1 --action=index,show,store,update,destroy --interactive=0 --connection=pgsql --force
```

### `core:module:scaffold-action`

Tambahkan endpoint status action secara incremental ke entity yang sudah dibuat oleh scaffold v4. Command ini hanya membuat atau memperbarui status action, controller, route, dan policy; artefak CRUD lain tidak dibuat ulang.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:scaffold-action PMB --table=m_jalur_pendaftaran --route=seting/jalur --folder=Seting --status=approve,reject --dry-run
podman exec superapps-kampus php artisan core:module:scaffold-action PMB --table=m_jalur_pendaftaran --route=seting/jalur --folder=Seting --status=approve,reject
```

`--force` hanya mengganti block status yang sebelumnya dibuat oleh command ini. Method atau route manual yang memakai nama sama tetapi tidak kompatibel akan dilaporkan sebagai konflik.
Permission route tidak dibuat langsung oleh generator; jalankan workflow sinkronisasi katalog fitur yang berlaku setelah endpoint baru ditambahkan.

### `core:module:sync:system-features`

Sinkronisasi katalog `system_modules` dan `system_features` dari struktur modul dan route repo.

Contoh:

```bash
podman exec superapps-kampus php artisan core:module:sync:system-features
podman exec superapps-kampus php artisan core:module:sync:system-features --reset --force
```

### `core:request:patch-required`

Mem-patch validasi FormRequest berdasarkan nullable schema tabel.

Contoh:

```bash
podman exec superapps-kampus php artisan core:request:patch-required Keuangan --dry-run
podman exec superapps-kampus php artisan core:request:patch-required Keuangan --connection=pgsql
```

## IAM Commands

### `iam:cache:findperm`

Mencari apakah sebuah `permission code` tersedia di cache login snapshot user IAM.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:cache:findperm 550e8400-e29b-41d4-a716-446655440000 keuangan.beasiswa.index
```

### `iam:cache:invalidate-user`

Menghapus cache permission milik user IAM berdasarkan username.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:cache:invalidate-user superadmin
```

### `iam:permissions:sync`

Membangun ulang `iam_permissions` dari protected routes pada codebase.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:permissions:sync
```

### `iam:routes:reset-catalog`

Menghapus cache katalog route IAM.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:routes:reset-catalog
```

### `iam:routes:sync`

Sinkronisasi route nyata pada codebase ke tabel `iam_routes`.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:routes:sync
podman exec superapps-kampus php artisan iam:routes:sync Keuangan
```

### `iam:sync:superuser`

Sinkronisasi seluruh permission aktif ke role `super_admin` dan invalidasi cache user terkait.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:sync:superuser
```

### `iam:user:create-super-admin`

Membuat user IAM baru dengan role `super_admin`.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:user:create-super-admin superadmin
podman exec superapps-kampus php artisan iam:user:create-super-admin superadmin --email=superadmin@kampus.local --password='Secret123!' --name='Super Admin' --must-change-password
```

### `iam:user:create-student`

Membuat akun IAM untuk mahasiswa yang sudah terdaftar, menetapkan role `student`,
dan menghubungkannya ke data mahasiswa berdasarkan NIM. Username akun menggunakan
NIM dalam huruf kecil. Jalankan tanpa opsi `--password` agar password diminta secara
interaktif dan tidak tersimpan di riwayat shell.

Contoh:

```bash
podman exec -it superapps-kampus php artisan iam:user:create-student 20260001
podman exec superapps-kampus php artisan iam:user:create-student 20260001 --password='StudentSecret123' --must-change-password
```

### `iam:validate-route-permissions`

Memvalidasi protected IAM routes terhadap binding route-permission yang sudah terdaftar.

Contoh:

```bash
podman exec superapps-kampus php artisan iam:validate-route-permissions
```

## Shared Document Commands

### `shared:documents:backfill-mongo-object-id`

Command legacy untuk backfill `mongo_object_id`.

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:backfill-mongo-object-id --batch=500
podman exec superapps-kampus php artisan shared:documents:backfill-mongo-object-id --batch=500 --from-mongo-id=665f3e4f1b2c3d4e5f678901
```

### `shared:documents:ensure-storage-folder`

Memastikan folder atau prefix storage untuk satu `file_category` tersedia di filesystem target.

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:ensure-storage-folder 12
```

### `shared:documents:parse`

Mengirim dokumen shared yang pending ke pipeline parsing, menandai parse yang sudah
selesai, dan mengantrekan ulang file in-flight yang tidak memiliki job parser setelah
ambang rekonsiliasi (default 15 menit).

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:parse
podman exec superapps-kampus php artisan shared:documents:parse --limit=100
```

### `shared:documents:re-embedding`

Mengisi ulang embedding `file_chunks` yang masih `NULL` dari konten Mongo.

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:re-embedding
podman exec superapps-kampus php artisan shared:documents:re-embedding --batch=250
```

### `shared:documents:similarity`

Menjalankan similarity search berbasis `pgvector` terhadap `file_chunks.embedding`.
Retrieval default memakai exact cosine; mode `hnsw` dapat dipilih lewat
`DOCUMENT_RETRIEVAL_MODE`. Ranking memakai BGE sebagai urutan utama dan dense
similarity sebagai fallback bila reranker tidak tersedia.

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:similarity "jadwal pembayaran semester"
podman exec superapps-kampus php artisan shared:documents:similarity "jadwal pembayaran semester" --limit=10 --json
```

### `shared:documents:sync-files`

Melakukan upsert data file dengan memindai folder literal yang dikonfigurasi pada `file_category`.

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:sync-files 12
```

### `shared:documents:sync-mongo-chunks`

Utility manual untuk migrasi chunk legacy yang masih mempunyai array `embedding`
di MongoDB. Command ini tidak lagi dijalankan scheduler; parser baru menulis vector
langsung ke PostgreSQL dan menyimpan hasil ekstraksi tanpa vector di MongoDB.

Contoh:

```bash
podman exec superapps-kampus php artisan shared:documents:sync-mongo-chunks
podman exec superapps-kampus php artisan shared:documents:sync-mongo-chunks --batch=1000 --reset-state
podman exec superapps-kampus php artisan shared:documents:sync-mongo-chunks --fresh-resync --from-mongo-id=665f3e4f1b2c3d4e5f678901
```

## Catatan Operasional

- Command yang punya opsi `--dry-run` sebaiknya dijalankan lebih dulu sebelum mode tulis.
- Command reset, clean, fresh, atau sync massal sebaiknya dijalankan saat Anda sudah memastikan backup dan scope targetnya benar.
- Beberapa command generator menerima `--connection=...`; gunakan nama koneksi Laravel yang memang tersedia di environment container.
- Untuk command copy data, default source saat ini mengarah ke `pgdb` dan database `siakad_unfari`.
