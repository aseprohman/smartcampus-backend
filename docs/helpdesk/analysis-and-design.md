# Analisis dan Rancangan Modul Helpdesk SmartKampus

## 1. Tujuan dan batas lingkup

Modul Helpdesk menyediakan pengajuan tiket oleh mahasiswa dan dosen, penanganan oleh operator, percakapan dua arah, catatan internal operator, attachment, assignment, prioritas `high`/`medium`/`low`, dan histori lifecycle yang dapat diaudit.

Rancangan backend sudah diimplementasikan pada modul Laravel `app/Modules/Helpdesk`, OpenAPI, serta seeder IAM dan data awal. Migration dan seed sudah diterapkan ke PostgreSQL lokal. Frontend operator belum direfaktor sampai kontrak backend ini dinyatakan stabil. Notifikasi dan deployment produksi tetap berada di luar scope.

## 2. Temuan integrasi existing

| Kebutuhan | Integrasi existing | Keputusan |
|---|---|---|
| Identitas requester/operator | `iam_users` | Semua actor direferensikan dengan integer `iam_users.id`. |
| Validasi mahasiswa/dosen | `iam_users_mapping` -> `mahasiswa` / `dosen_staff` | Tipe requester ditentukan server dari mapping, bukan input bebas. `requester_type` pada tiket hanya snapshot historis. |
| Portal akses | `iam_workspaces` dengan code `student`, `lecturer`, `operator` | Tiket merekam workspace asal. Menu dan akses operator tetap dikelola IAM. |
| Unit penanggung jawab | `m_unit_kerja` | Team helpdesk dapat ditautkan opsional ke unit kerja existing. |
| File | Shared `file` + `file_category`, binary pada storage/S3 | Helpdesk hanya menyimpan relasi dan snapshot nama/MIME/ukuran. Upload/preview/download memakai service Shared. |
| Audit | IAM audit/security + `X-Request-Id` | `helpdesk_ticket_events` menyimpan histori bisnis; audit IAM tetap dipakai untuk mutasi penting/security boundary. |
| Percakapan Chat existing | Modul Chat berbasis MongoDB | Tidak dijadikan sumber tiket. Helpdesk membutuhkan lifecycle, assignment, filter, dan laporan relasional di PostgreSQL. Integrasi Chat dapat menjadi fase lanjutan, bukan dependensi MVP. |

`iam_workspaces` adalah katalog portal/menu, bukan tenant boundary. Karena aplikasi belum menerapkan request-level multitenancy, desain ini juga tidak menambahkan `tenant_id`.

## 3. Aktor dan aturan akses

### Mahasiswa/dosen

- Harus terautentikasi sebagai `iam_users` aktif dan memiliki mapping aktif/valid ke `mahasiswa` atau `dosen_staff`.
- Dapat membuat tiket, melihat tiket miliknya, mengirim public reply, menambah attachment, membatalkan tiket sebelum terminal, dan meminta reopen pada tiket resolved sesuai kebijakan.
- Tidak dapat melihat internal note, assignment internal, atau tiket pengguna lain.
- `requester_user_id` selalu diambil dari token; `requester_type` dan workspace asal divalidasi server.

### Operator

- Akses ditentukan IAM permission dan scope, bukan sekadar keanggotaan team atau visibilitas menu frontend.
- Dapat melihat queue team, claim/assign/reassign, mengubah status/prioritas/kategori, public reply, menulis internal note, resolve, close, dan reopen sesuai permission.
- Anggota hanya boleh menjadi assignee jika tercatat pada `helpdesk_team_members` untuk team tiket. Lead/supervisor dapat menangani queue team sesuai policy.

Permission route yang dihasilkan dan dipakai pada implementasi:

| Permission | Pengguna |
|---|---|
| `helpdesk.tickets.index/show/store` | Mahasiswa, dosen |
| `helpdesk.tickets.reply` | Mahasiswa, dosen |
| `helpdesk.tickets.attachments.store/preview` | Mahasiswa, dosen |
| `helpdesk.lookups.categories` | Mahasiswa, dosen |
| `helpdesk.operator.tickets.index/show` | Operator |
| `helpdesk.operator.tickets.claim/assign` | Operator; assignment lintas anggota dibatasi lead/admin |
| `helpdesk.operator.tickets.reply` | Operator; visibility request membedakan public reply/internal note |
| `helpdesk.operator.tickets.priority/transition` | Operator |
| `helpdesk.operator.tickets.attachments.store/preview` | Operator |
| `helpdesk.master.categories.*`, `helpdesk.master.teams.*`, `helpdesk.master.sla_policies.*` | Helpdesk admin |
| `helpdesk.master.team_members.*` | Helpdesk admin |

Route operator ditempatkan pada feature IAM `Helpdesk.Operator`, terpisah dari `Helpdesk.Ticketing`. Pemisahan ini wajib karena IAM mengelompokkan permission menjadi read/change per feature; tanpa feature terpisah, grant requester dapat ikut membuka endpoint operator.

## 4. Lifecycle tiket

```text
open -> assigned -> in_progress -> waiting_requester
  |         |            |               |
  |         +------------+---------------+
  |                      v
  +-----------------> resolved -> closed
                           |
                           +-> in_progress (reopen)

open/assigned/in_progress/waiting_requester -> cancelled
```

Aturan utama:

- `open`: tiket baru, belum diklaim.
- `assigned`: team dan/atau operator sudah ditentukan.
- `in_progress`: operator sedang menangani.
- `waiting_requester`: operator menunggu informasi dari pengaju; public reply dari pengaju dapat mengembalikan ke `in_progress` melalui action transaksional.
- `resolved`: solusi sudah diberikan tetapi masih dapat direopen.
- `closed`: terminal normal; hanya supervisor yang dapat membuka kembali bila kebijakan mengizinkan.
- `cancelled`: terminal karena dibatalkan pengaju/operator berwenang.
- Setiap transisi wajib divalidasi di Domain service dan dicatat ke `helpdesk_ticket_events` dalam transaksi yang sama.
- `row_version` digunakan untuk optimistic locking agar dua operator tidak saling menimpa assignment/status.

Prioritas hanya menerima `high`, `medium`, atau `low`. Queue default diurutkan berdasarkan prioritas (`high` terlebih dahulu), deadline SLA, lalu aktivitas terlama.

## 5. Alur pemohon

1. Pengguna membuka menu Helpdesk pada workspace Student atau Lecturer.
2. Backend memverifikasi IAM user dan `iam_users_mapping`.
3. Pengguna mengisi kategori, subjek, uraian, prioritas, dan attachment opsional.
4. Sistem membuat tiket dan event `created` dalam satu transaksi, lalu menyimpan attachment melalui Shared file service dan mencatat event `attachment_added`.
5. Tiket diarahkan ke `default_team_id` kategori bila tersedia; bila tidak, masuk unassigned queue.
6. Pengguna melihat timeline public, membalas, dan menambahkan attachment. Internal note tidak pernah masuk response requester.
7. Saat resolved, pengguna dapat mengonfirmasi/menunggu auto-close pada kebijakan fase implementasi, atau meminta reopen.

Form minimal:

- Kategori: required, category aktif.
- Subjek: required, maksimal 200 karakter.
- Deskripsi: required, tidak boleh blank.
- Prioritas: required, salah satu `high`, `medium`, `low`; default `medium` dapat diterapkan UI/API.
- Attachment: opsional, multi-file. Batas jumlah, ukuran, dan MIME harus mengikuti konfigurasi service Shared; validasi MIME memakai hasil server-side, bukan nama ekstensi.

## 6. Workspace operator

Queue operator perlu menyediakan:

- Ringkasan jumlah unassigned, assigned-to-me, open/in-progress, waiting requester, overdue, resolved.
- Filter nomor tiket, requester/NIM/NIP, kategori, priority, status, team, assignee, dan rentang tanggal.
- Default sort priority -> due date -> oldest activity.
- Detail berisi identitas requester yang diizinkan, isi tiket, public timeline, internal note, attachment, assignment, dan audit timeline.
- Aksi atomik: claim, assign/reassign, ubah priority/category, mulai proses, menunggu requester, resolve, reopen, close, cancel.
- Public reply dan internal note harus tampil berbeda dengan jelas. Internal note tidak boleh terkirim lewat notifikasi requester atau endpoint requester.
- Claim/assignment harus memakai transaksi dan optimistic lock/conditional update agar hanya satu operator menang.

## 7. Model data

| Tabel | Tanggung jawab |
|---|---|
| `helpdesk_teams` | Queue/team penanggung jawab, opsional terkait `m_unit_kerja`. |
| `helpdesk_team_members` | Operator yang dapat di-assign dalam suatu team; role hanya `member`/`lead`, bukan pengganti IAM permission. |
| `helpdesk_categories` | Kategori pengajuan dan routing default team. |
| `helpdesk_tickets` | Aggregate/root ticket dan state terkini untuk queue cepat. |
| `helpdesk_ticket_messages` | Public reply, internal note, dan system message; mendukung reply-to. |
| `helpdesk_ticket_attachments` | Relasi attachment ke tiket/pesan dan metadata `file` Shared. |
| `helpdesk_ticket_events` | Histori append-only untuk status, assignment, priority, category, message, dan attachment. |
| `helpdesk_sla_policies` | Scope kebijakan SLA berdasarkan kategori dan tipe requester. |
| `helpdesk_sla_targets` | Target first response dan resolution untuk tiap priority. |
| `helpdesk_ticket_slas` | Snapshot policy, deadline, pause, dan breach per tiket. |

Keputusan integritas penting dalam DDL:

- `ticket_no` dipakai sebagai referensi publik utama dan `uid` tetap didukung untuk deep-link/integrasi. ID integer tetap dikembalikan sebagai command identifier bersama `row_version`, tetapi tidak perlu dipakai sebagai URL detail frontend.
- Composite FK memastikan `reply_to_message_id` dan `message_id` attachment selalu berasal dari tiket yang sama.
- Composite FK assignment memastikan assignee adalah anggota team yang ditunjuk.
- Tiket/pesan/event tidak memakai soft delete agar histori operasional tidak diam-diam hilang. Master team/kategori boleh dinonaktifkan/soft delete.
- Ticket number memakai sequence global dengan format `HD-YYYYMM-########`; sequence global mencegah bentrok lintas bulan.
- Event metadata adalah detail bisnis non-rahasia. Credential, token, dan isi binary tidak boleh disimpan di sana.

DDL lengkap: [helpdesk-postgresql.sql](./helpdesk-postgresql.sql).

## 8. Matriks dampak implementasi lanjutan

| Area | Dampak |
|---|---|
| Backend | Modul baru `app/Modules/Helpdesk` dengan Domain/Application/Infrastructure/Presentation dan provider terdaftar. |
| API | Endpoint requester (create/list/detail/reply/attachment), operator (dashboard/queue/detail/claim/assign/transition/reply/note), master team/kategori/SLA, serta lookup anggota team eligible. Detail menerima `ticket_no`, UUID, atau ID legacy; tetap versionless dan memakai `ApiResponse`. |
| IAM | Permission, route-permission binding, serta menu pada workspace `student`, `lecturer`, dan `operator`. |
| Shared/S3 | Kategori file `helpdesk_attachment`; upload/preview/download melalui Shared service dengan authorization ticket. |
| PostgreSQL | 10 tabel baru, 1 sequence, constraints/indexes, seed kategori, team, dan SLA default. |
| MongoDB | Tidak diperlukan sebagai sumber data Helpdesk. IAM audit detail boleh tetap mengikuti mekanisme Mongo existing. |
| Redis | Opsional untuk rate limit, idempotency create/reply, lock claim, cache counter; bukan sumber kebenaran. |
| Queue | Notifikasi email/push/realtime dijalankan after-commit; kegagalan notifikasi tidak menggagalkan tiket. |
| Reverb | Opsional untuk pembaruan queue/timeline; REST tetap lengkap tanpa realtime. |
| Audit | Mutasi penting dicatat ke event bisnis dan IAM audit dengan `X-Request-Id`. |

## 9. Transaction boundary dan keamanan

- Create ticket dan event `created` dibuat atomik. Metadata attachment, update aktivitas/versi tiket, dan event dibuat atomik; file Shared dibersihkan secara kompensasi bila transaksi metadata gagal. Kebutuhan all-or-nothing untuk seluruh batch attachment awal tetap dapat ditambahkan bila storage adapter mendukungnya.
- Assign/claim, status transition, priority/category change, serta event terkait dibuat atomik.
- Notifikasi dan broadcast belum diaktifkan; saat ditambahkan harus dikirim setelah commit.
- Idempotency key dan rate limit khusus Helpdesk adalah hardening lanjutan; endpoint saat ini tetap mengikuti middleware API global.
- Semua query requester wajib scope `requester_user_id = authenticated user`.
- Semua query operator wajib permission + team/access scope. Menu frontend bukan authorization.
- Preview/download attachment memverifikasi akses terhadap tiket sebelum memanggil Shared preview service.
- Nama file dari pengguna tidak digunakan sebagai storage path; service Shared menentukan path aman.
- Internal note disaring di query/resource, bukan hanya disembunyikan di UI.

## 10. Keputusan implementasi dan pengembangan lanjutan

- Satu akun tidak diperlakukan sekaligus sebagai mahasiswa dan dosen pada satu tiket; workspace asal menentukan tipe requester yang disnapshot.
- Assignment MVP adalah satu team dan maksimal satu operator aktif per tiket.
- Tidak ada akses guest/public; pengguna wajib login.
- SLA 24x7 diterapkan sebagai snapshot per tiket, berhenti saat `waiting_requester`, dilanjutkan saat requester membalas, dan breach dievaluasi scheduler setiap menit. Kalender jam kerja/non-24x7 belum didukung dan ditolak oleh validation API.
- Escalation notification, rating kepuasan, knowledge base, watcher/CC, dan integrasi Chat berada di luar scope saat ini.
- Attachment dibatasi maksimum 5 file dan 10 MiB per file dengan allowlist MIME dokumen/gambar yang divalidasi server.
- Hard delete tiket tidak disediakan dari API.

Kontrak siap-frontend berada di `storage/api-docs/Helpdesk.openapi.json`. Resource tiket, message, attachment, SLA, dashboard, operator lookup, dan eligible user memakai schema nested eksplisit agar generator frontend tidak menurunkannya menjadi `string`. Endpoint penting untuk implementasi UI:

- `GET /api/helpdesk/operator/tickets/dashboard/summary` untuk card/ringkasan operator.
- `GET /api/helpdesk/operator/tickets/lookups/options` untuk filter queue dan capability UI.
- `GET /api/helpdesk/operator/tickets/{ticketReference}` untuk workspace detail berdasarkan nomor tiket/UUID.
- `GET /api/helpdesk/master/teams/{teamId}/members/eligible-users` untuk autocomplete penunjukan anggota team.
- Response reply mengembalikan `message.id`; nilai tersebut dapat dikirim sebagai `message_id` ketika mengunggah attachment yang terkait pesan.

## 11. Acceptance criteria implementasi

- DDL hanya memakai FK existing yang terverifikasi: `iam_users`, `iam_users_mapping` secara aplikasi, `iam_workspaces`, `m_unit_kerja`, dan `file`.
- Constraint database menolak priority/status tidak dikenal, reply lintas tiket, attachment message lintas tiket, serta assignee di luar team.
- Mahasiswa/dosen hanya dapat melihat public timeline tiket sendiri.
- Operator dapat menangani queue team, dashboard agregat, claim/assignment, internal note, lifecycle, dan SLA sesuai permission dan scope.
- Binary attachment tidak disimpan di PostgreSQL; hanya metadata dan FK Shared.
- Semua perubahan lifecycle dapat direkonstruksi dari `helpdesk_ticket_events` dan dikorelasikan dengan request ID.

## 12. Verifikasi sebelum migrasi produksi

Migration dan seed telah dijalankan pada PostgreSQL lokal. Worker scheduler wajib aktif agar timestamp breach SLA tersimpan. Sebelum deployment produksi tetap jalankan pemeriksaan berikut pada target environment:

```bash
podman exec superapps-kampus php artisan migrate:status
podman exec superapps-kampus php artisan route:list --path=api/helpdesk
podman exec superapps-kampus php artisan core:module:sync:system-features
podman exec superapps-kampus php artisan iam:routes:sync
podman exec superapps-kampus php artisan iam:permissions:sync
podman exec superapps-kampus php artisan db:seed --class='App\Modules\Helpdesk\Infrastructure\Database\Seeders\HelpdeskDatabaseSeeder' --force
podman exec superapps-kampus php artisan test tests/Unit/Modules/Helpdesk
```

Sebelum migrasi, cek tipe kolom/FK pada database target karena repository memuat campuran legacy schema dan Laravel-managed schema. Rollback harus menghapus objek dalam urutan: events, attachments, messages, tickets, categories, team members, teams, lalu sequence. Data `file` dan object S3 tidak boleh ikut dihapus otomatis oleh rollback schema.
