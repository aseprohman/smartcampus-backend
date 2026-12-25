# IAM Redis Cache

## Purpose

Dokumentasi ini menjelaskan key Redis IAM, invalidation, rate limit, observability, dan command operasional yang aman.

## Key Catalog

- User login snapshot: `iam:login:{uid}`
  - Snapshot menyimpan mapping user pada key `mahasiswa`, `dosenstaff`, dan `pmbcalon` sebagai ID integer atau `null`.
  - Default TTL: `15 menit`
  - Env: `IAM_LOGIN_SNAPSHOT_CACHE_TTL_MINUTES`
  - Config: `iam.login_snapshot_cache_ttl_minutes` di `config/iam.php`
- Global route catalog: `iam:routes:catalog`
- Login rate limit: `prod-iam-rate-login-{identifier_hash}-{ip_hash}`
- Command lock: `prod-iam-lock-cmd-{command_slug}`
- Invalidation idempotency: `prod-iam-idem-invalidate-perm-cache-{correlation_id}-{targets_hash}`

## Invalidation Rules

- PostgreSQL tetap source of truth.
- Redis invalidation user dilakukan lewat delete key `iam:login:{uid}`.
- Perubahan Eloquent pada `iam_users_mapping` menginvalidasi snapshot user terkait setelah transaksi berhasil commit.
- Snapshot lama yang belum memiliki tiga key mapping dibangun ulang otomatis pada pembacaan berikutnya.
- Redis invalidation route dilakukan lewat delete key `iam:routes:catalog`.
- Saat ada transaksi aktif, invalidation ditunda ke `afterCommit`.
- Rollback tidak boleh menghapus snapshot user atau route catalog.

## Login Rate Limit

- Login rate limit memakai counter atomic Laravel `RateLimiter`.
- Key menyimpan hash identifier dan hash IP, bukan nilai mentah.
- Successful login menghapus limiter key.
- Blocked login mengembalikan error API standar `429`.

## Cache Observability

- Observability cache hanya menulis ke MongoDB.
- Collection default: `diagnostic_events`
- Toggle:
  - `IAM_CACHE_OBSERVABILITY_ENABLED`
  - `IAM_CACHE_OBSERVABILITY_SAMPLE_RATE`
- Hit/miss hot path boleh disampling.
- Invalidation dan blocked rate limit direkam secara always-on saat feature enabled.
- Jangan log password, token, OTP, secret, client secret, atau raw Redis payload.

## Safe Commands

Gunakan command berikut:

```bash
podman exec superapps-kampus php artisan iam:cache:inspect --user={uuid}
podman exec superapps-kampus php artisan iam:cache:inspect --permission=iam.user.index --route
podman exec superapps-kampus php artisan iam:cache:invalidate --user={uuid}
podman exec superapps-kampus php artisan iam:cache:invalidate --role={uuid}
podman exec superapps-kampus php artisan iam:cache:invalidate --permission=iam.user.index
podman exec superapps-kampus php artisan iam:cache:invalidate --route
podman exec superapps-kampus php artisan iam:cache:invalidate --scope-type={uuid}
podman exec superapps-kampus php artisan iam:cache:warm-user {user_id}
```

Catatan:

- Tidak ada `Cache::flush()` atau `Redis::flushdb()`.
- `--all` hanya untuk broad preview dan menolak jalan tanpa `--force`.
- Broad action tetap tidak melakukan global Redis flush.

## Config

Config utama di `config/iam.php`:

- `iam.login_snapshot_cache_ttl_minutes`
- `iam.cache.ttl_seconds`
- `iam.cache.route_permission_ttl_seconds`
- `iam.cache.prefix_env`
- `iam.cache_invalidation.queue_connection`
- `iam.cache_invalidation.queue`
- `iam.cache_invalidation.idempotency_ttl_seconds`
- `iam.cache_observability.enabled`
- `iam.cache_observability.sample_rate`
- `iam.cache_observability.collection`
- `iam.login.max_attempts`
- `iam.login.decay_seconds`

Backward compatibility tetap dipertahankan untuk env lama seperti `IAM_CACHE_TTL`, `IAM_PERMISSION_CACHE_TTL`, `IAM_ROUTE_PERMISSION_CACHE_TTL`, dan `AUDIT_QUEUE_*`.

## Warnings

- Jangan jalankan global Redis flush untuk IAM.
- Jangan gunakan Redis sebagai source of truth permission.
- Jangan expose raw cached payload atau secret pada output command.
