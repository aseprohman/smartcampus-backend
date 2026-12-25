# IAM MongoDB Logging

## Purpose

Dokumentasi ini menjelaskan struktur dan alur logging MongoDB untuk modul IAM.

- PostgreSQL `iam_audit_events` dan `iam_security_events` tetap menjadi sumber summary, pencarian, dan reporting.
- MongoDB dipakai untuk detail payload dan observability:
  - `audit_events`
  - `security_events`
  - `activity_logs`
  - `api_request_logs`
  - `integration_events`
  - `job_events`
- Setiap collection utama dapat memiliki archive sibling:
  - `<collection>_archive`

MongoDB log collections bukan domain model CRUD dan tidak dibuat sebagai model Eloquent yang editable.

## Container Runtime

Build dan recreate MongoDB dengan named volume yang tetap dipertahankan:

```bash
./podman-run-mongo.sh --build
./podman-run-api.sh
./refresh-config.sh
./podman-check-mongo-collections.sh
```

Runtime memakai `.env-mongo` untuk server dan `.env` untuk koneksi Laravel. Nilai
host, port, database, username, password, dan authentication database harus sama.
Gunakan `MONGODB_URI=null` ketika memakai variabel `MONGODB_*` individual karena
nilai dalam `podman --env-file` tidak melakukan interpolasi placeholder secara
rekursif.

Script MongoDB melakukan authenticated readiness check dan bootstrap collection
serta index secara idempotent. Port host hanya dibind ke `127.0.0.1`; komunikasi
aplikasi memakai network container internal.

## Init Command

Gunakan command berikut untuk menyiapkan collection dan index MongoDB IAM:

```bash
podman exec superapps-kampus php artisan iam:mongo-logs:init --dry-run
podman exec superapps-kampus php artisan iam:mongo-logs:init --with-archive
```

Perilaku command:

- `--dry-run`: menampilkan rencana collection/index tanpa write.
- `--with-archive`: memastikan collection utama dan archive tersedia.
- Aman dijalankan berulang kali.
- Tidak membuat sample log record.
- Tidak membuat PostgreSQL migration.

## Index Strategy

Index utama yang dijaga idempotent:

- `event_id`
- `correlation_id`
- `correlation_id + created_at`
- `module`
- `actor.id`
- `entity.type + entity.id`
- `event_type`
- `event_type + status + created_at`
- `action + created_at`
- `status`
- `created_at`

Retensi:

- Archive memakai command `iam:archive-old-logs`.
- TTL tidak aktif default.
- Config retention tersedia di `config/audit.php`.

## Safe Payload Policy

Field sensitif tidak boleh pernah masuk log detail:

- `password`
- `token`
- `access_token`
- `refresh_token`
- `id_token`
- `secret`
- `client_secret`
- `provider_token`
- `provider_code`
- `authorization`
- `authorization_code`
- `authorization_header`
- `otp`
- `credential`
- `private_key`

Kebijakan umum:

- Jangan log request body secara default.
- Jangan log response body secara default.
- Jangan log `Authorization` header.
- Jangan log raw provider payload yang bisa mengandung secret.

## Event Matrix

Gunakan logger sesuai jenis kejadian:

- Mutation domain IAM:
  - PostgreSQL summary `iam_audit_events`
  - MongoDB detail `audit_events`
  - contoh action: `iam.role.updated`
- Security boundary failure:
  - PostgreSQL summary `iam_security_events`
  - MongoDB detail `security_events`
  - contoh action: `iam.permission.denied`
  - contoh action: `iam.account.locked_access_blocked`
- Sensitive read:
  - MongoDB `activity_logs`
  - contoh action: `iam.auth.me.view`
  - contoh action: `iam.audit_events.index.view`
- API observability:
  - MongoDB `api_request_logs`
  - route IAM protected only
- Provider / external integration:
  - MongoDB `integration_events`
  - contoh action: `iam.identity_provider.discovery.fetch`
  - contoh action: `iam.identity_provider.test_connection.failed`
- Command / scheduler / job:
  - MongoDB `job_events`
  - contoh action: `iam.job.archive_old_logs.success`

## Logger Guide

Service yang dipakai:

- `IamAuditLoggerService`: mutation audit summary + detail dispatch.
- `SecurityEventService`: security summary + detail dispatch.
- `IamActivityLoggerService`: sensitive read activity log.
- `IamApiRequestLoggerService`: API request observability protected IAM routes.
- `IamIntegrationEventLoggerService`: integration/provider event queue dispatch.
- `IamMongoLogService`: Mongo detail writer, schema normalizer, init collection/index, archive, helper event standardization.

Contoh action naming yang dipakai saat ini:

- `iam.permission.denied`
- `iam.account.inactive_access_blocked`
- `iam.oauth_client.invalid`
- `iam.audit_events.index.view`
- `iam.security_events.index.view`
- `iam.identity_provider.test_connection.success`
- `iam.job.cleanup_expired_oauth_tokens.success`
- `iam.job.sync_route_permissions.failed`

## Middleware Order

Middleware alias yang relevan:

- `iam.correlation`
- `iam.api-log`
- `permission`
- `iam.active`
- `iam.oauth-client`

Urutan yang direkomendasikan di route IAM:

1. `iam.correlation`
2. `request.id`
3. auth / account / permission / oauth-client middleware sesuai route
4. `iam.api-log` pada protected route group

Catatan:

- `iam.correlation` menormalkan `X-Request-Id` / `X-Correlation-Id`.
- Response header `X-Request-Id` tetap tersedia.
- Logging tidak boleh mengubah status code atau shape response.

## Verification

Command yang disarankan:

```bash
podman exec superapps-kampus php artisan iam:mongo-logs:init --dry-run
podman exec superapps-kampus php vendor/bin/phpunit tests/Modules/IAM tests/Unit/IamMongoLogServiceTest.php
podman exec superapps-kampus php vendor/bin/phpunit tests/Modules/IAM/Unit/IamMongoLogServiceInitTest.php
podman exec superapps-kampus php vendor/bin/phpunit tests/Modules/IAM/Unit/IamMongoLogServiceSchemaTest.php
podman exec superapps-kampus php vendor/bin/phpunit tests/Modules/IAM/Feature/Middleware/EnsureIamCorrelationIdTest.php
podman exec superapps-kampus php vendor/bin/phpunit tests/Modules/IAM/Feature/Middleware/LogIamApiRequestTest.php
podman exec superapps-kampus php vendor/bin/pint --test app/Modules/IAM/Application/Commands app/Modules/IAM/Application/Services app/Modules/IAM/Presentation/Http/Middleware app/Modules/IAM/Presentation/Http/Controllers app/Modules/IAM/Infrastructure/Jobs app/Modules/IAM/Documentation tests/Modules/IAM/Unit tests/Modules/IAM/Feature tests/Unit/IamMongoLogServiceTest.php
```

Catatan verifikasi:

- `php artisan test --filter=IAM` tidak cukup untuk suite modular IAM di repo ini karena filter hanya mencocokkan nama class tertentu; gunakan path `tests/Modules/IAM` untuk coverage final.
- Larastan/PHPStan belum dijalankan pada task ini karena repo belum menyediakan file konfigurasi `phpstan.neon*` yang dapat dipakai langsung dari workspace saat ini.
- Full integration test yang menulis ke Mongo produksi tidak diperlukan; unit/feature coverage memakai koneksi test atau mock dan manual check cukup untuk memastikan payload sensitif tetap ter-redact.

Manual checks:

- Login failure menghasilkan security event tanpa password/token.
- Permission denied menghasilkan security event sebelum response 403.
- `/api/iam/auth/me` mendorong activity log.
- Audit/security index mendorong activity log tanpa payload event penuh.
- Protected IAM route mendorong API request log tanpa body atau `Authorization` header.
- Identity provider test mendorong integration event success/failure tanpa `client_secret`.
- Command archive/cleanup/sync menghasilkan job event standar.

## Non-goals

- Tidak ada seed data log.
- Tidak ada endpoint CRUD MongoDB log.
- Tidak ada perubahan kontrak response endpoint IAM.
