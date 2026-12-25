# IAM Web Monitoring Deployment

## Packages Used

The monitoring surface depends on:
- `laravel/horizon`
- `laravel/pulse`
- `sentry/sentry-laravel`

Commands used during integration:

```bash
podman exec superapps-kampus composer require laravel/horizon laravel/pulse sentry/sentry-laravel --no-interaction
podman exec superapps-kampus php artisan horizon:install
podman exec superapps-kampus php artisan vendor:publish --tag=pulse-config --tag=pulse-migrations --force
podman exec superapps-kampus php artisan vendor:publish --provider="Sentry\\Laravel\\ServiceProvider" --tag=sentry-config --force
```

## Required Environment

Minimum rollout variables:

```dotenv
IAM_WEB_MONITORING_ENABLED=true
IAM_WEB_SUPERUSER_ROLE_CODES=super_admin
IAM_WEB_SUPERUSER_EMAILS=
IAM_WEB_SUPERUSER_USERNAMES=
HORIZON_ENABLED=true
HORIZON_PATH=horizon
PULSE_ENABLED=true
PULSE_PATH=pulse
PULSE_CACHE_DRIVER=redis
CACHE_SERIALIZABLE_CLASSES=Illuminate\Support\Collection,stdClass,Carbon\CarbonImmutable
SENTRY_LARAVEL_DSN=
SENTRY_TRACES_SAMPLE_RATE=0.0
SENTRY_PROFILES_SAMPLE_RATE=0.0
IAM_SENTRY_TEST_EVENT_ENABLED=false
UPTIME_KUMA_ENABLED=false
UPTIME_KUMA_PUBLIC_STATUS_URL=
UPTIME_KUMA_API_URL=
UPTIME_KUMA_API_TOKEN=
UPTIME_KUMA_CACHE_TTL_SECONDS=60
```

Operationally useful optional variables:
- `HORIZON_NAME`
- `HORIZON_DOMAIN`
- `HORIZON_PREFIX`
- `PULSE_DOMAIN`
- `PULSE_STORAGE_DRIVER`
- `PULSE_DB_CONNECTION`
- `PULSE_INGEST_DRIVER`
- `PULSE_REDIS_CONNECTION`
- `PULSE_CACHE_DRIVER`
- `SENTRY_ENVIRONMENT`
- `SENTRY_RELEASE`
- `SENTRY_SEND_DEFAULT_PII`
- `SENTRY_ENABLE_LOGS`

## Database and Migrations

Run package migrations before opening the monitoring dashboard:

```bash
podman exec superapps-kampus php artisan migrate
```

Expected package migrations in this repo:
- Pulse tables published into `database/migrations`
- Horizon does not add separate IAM schema objects

## Cache and Route Refresh

Refresh compiled state after env or route changes:

```bash
podman exec superapps-kampus php artisan route:clear
podman exec superapps-kampus php artisan route:cache
podman exec superapps-kampus php artisan config:clear
podman exec superapps-kampus php artisan config:cache
```

## Runtime Processes

Required runtime expectations:
- Redis must be available for Horizon queue monitoring.
- Horizon process must be started separately from web workers.
- Scheduler should remain active for framework and package recurring tasks.

Typical process commands:

```bash
podman exec superapps-kampus php artisan horizon
podman exec superapps-kampus php artisan schedule:work
```

## Verification Checklist

After deployment:
1. Open `GET /iam/login` and confirm the Blade login page renders.
2. Log in with an active superuser and confirm redirect to `GET /iam/admin`.
3. Confirm a normal user is denied from `/iam/admin`.
4. Confirm `/api/iam/*` still behaves with bearer-token JSON auth only.
5. Confirm Horizon is reachable only through a web session at `/{HORIZON_PATH}`.
6. Confirm Pulse is reachable only through a web session at `/{PULSE_PATH}`.
7. Confirm Sentry page works with empty DSN and shows disabled status safely.
8. Confirm Uptime Kuma page renders disabled state when not configured.

## Uptime Kuma Modes

Supported read-only modes:
- `UPTIME_KUMA_PUBLIC_STATUS_URL` for public status scraping
- `UPTIME_KUMA_API_URL` plus `UPTIME_KUMA_API_TOKEN` for authenticated API polling

Only one mode is required. The UI never reveals the API token.

## Rollback Plan

Quick rollback without touching existing IAM API routes:
1. Set `IAM_WEB_MONITORING_ENABLED=false`.
2. Optionally set `HORIZON_ENABLED=false` and `PULSE_ENABLED=false`.
3. Optionally clear `SENTRY_LARAVEL_DSN`.
4. Refresh route and config cache.

Commands:

```bash
podman exec superapps-kampus php artisan route:clear
podman exec superapps-kampus php artisan config:clear
podman exec superapps-kampus php artisan route:cache
podman exec superapps-kampus php artisan config:cache
```
