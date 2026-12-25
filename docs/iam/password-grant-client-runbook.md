# IAM Password Grant Client Runbook

Gunakan runbook ini saat login IAM gagal karena password grant client Passport tidak valid.

## Langkah cek

1. Pastikan runtime config memuat:
   - `PASSPORT_PASSWORD_CLIENT_ID`
   - `PASSPORT_PASSWORD_CLIENT_SECRET`
2. Pastikan record `oauth_clients` untuk ID tersebut:
   - ada
   - `revoked = false`
   - mendukung grant `password`
   - provider sesuai `IAM_PASSPORT_USER_PROVIDER` atau `users`

## Perbaikan aman

Jika client belum ada atau sudah tidak valid:

```bash
podman exec superapps-kampus php artisan iam:passport:ensure-password-client --rotate
```

Jika belum pernah ada client aktif:

```bash
podman exec superapps-kampus php artisan iam:passport:ensure-password-client
```

Command akan menampilkan:
- `PASSPORT_PASSWORD_CLIENT_ID`
- `PASSPORT_PASSWORD_CLIENT_SECRET`

Salin nilainya ke env runtime aplikasi, lalu reload config/cache aplikasi bila environment memakai config cache.

## Catatan

- Secret password grant client tetap server-side only.
- Login IAM tidak boleh mengambil client secret dari request user.
- Saat client invalid, API publik tetap mengembalikan error generik, sementara detail reason dicatat di log internal.
