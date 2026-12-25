# IAM OAuth Password Grant Recovery

## Gejala

Jika login `/api/iam/auth/login` selalu mengembalikan:

```json
{
  "success": false,
  "message": "OAuth token issuance is unavailable.",
  "code": "SERVICE_UNAVAILABLE"
}
```

maka masalahnya bukan pada username/password user, tetapi pada infrastruktur password grant client Passport yang dipakai IAM untuk menerbitkan token.

## Arti Error

Response ini muncul saat password grant client runtime tidak usable. Penyebab yang paling umum:

- `PASSPORT_PASSWORD_CLIENT_ID` kosong atau stale
- `PASSPORT_PASSWORD_CLIENT_SECRET` kosong atau stale
- row `oauth_clients` untuk client tersebut tidak ada
- client sudah `revoked`
- client tidak mendukung grant `password`
- provider client tidak cocok dengan `iam.passport.user_provider` yang default-nya `passport_users`

## Jalur Recovery Resmi

Gunakan command berikut:

```bash
podman exec superapps-kampus php artisan iam:passport:ensure-password-client
```

Command akan menampilkan:

- snapshot diagnosis runtime
- checklist recovery
- `PASSPORT_PASSWORD_CLIENT_ID` dan `PASSPORT_PASSWORD_CLIENT_SECRET` bila secret masih tersedia atau client baru dibuat

Jika command mendeteksi active client ada tetapi secret plain tidak lagi tersedia untuk disinkronkan ke runtime, jalankan:

```bash
podman exec superapps-kampus php artisan iam:passport:ensure-password-client --rotate
```

## Checklist Diagnosis

Periksa urutan berikut:

1. `config('iam.passport.password_client_id')`
2. `config('iam.passport.password_client_secret')`
3. row `oauth_clients.id = configured_client_id`
4. nilai `revoked`
5. dukungan grant `password`
6. kecocokan `provider` dengan `config('iam.passport.user_provider')`

Jika ada mismatch, jangan ubah flow `AuthService::login()` atau `PassportTokenIssuer`. Pulihkan client Passport dan sinkronkan env runtime.

## Setelah Recovery

- pasang `PASSPORT_PASSWORD_CLIENT_ID` dan `PASSPORT_PASSWORD_CLIENT_SECRET` hasil command ke environment runtime
- reload config/cache aplikasi bila environment memakai config cache
- ulangi login dengan user valid

## Catatan Keamanan

- jangan kirim client secret dari frontend/mobile ke endpoint login
- jangan expose alasan internal mismatch ke response API publik
- tetap pertahankan response `SERVICE_UNAVAILABLE` generik untuk client aplikasi
