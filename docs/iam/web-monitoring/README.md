# IAM Web Monitoring

This document describes the internal IAM web monitoring surface introduced for the modular IAM module.

## Scope

Included in this task pack:
- dedicated web login at `/iam/login`
- internal monitoring dashboard at `/iam/admin`
- Horizon access behind `auth:web`
- Pulse access behind `auth:web`
- Sentry status page and optional non-production test event
- Uptime Kuma read-only status page

Explicitly skipped:
- Redis debug pages
- queue or job control pages
- permission seed management
- MongoDB audit, activity, or security event additions

## Guard Separation

IAM now supports two distinct access modes:

| Mode | Surface | Guard | Auth Material | Response Shape |
| --- | --- | --- | --- | --- |
| API | `/api/iam/*` | `auth:api` | Passport bearer token | JSON |
| Web | `/iam/*`, `/horizon`, `/pulse` | `auth:web` | Laravel session cookie | Blade / redirect |

Important rules:
- Web login must not mint Passport tokens.
- API bearer tokens must not unlock the monitoring web surface.
- Existing `/api/iam/*` routes, names, and token flow stay unchanged.

## Web Routes

Primary module-owned routes:
- `GET /iam/login`
- `POST /iam/login`
- `POST /iam/logout`
- `GET /iam/admin`
- `GET /iam/admin/sentry`
- `POST /iam/admin/sentry/test-event`
- `GET /iam/admin/uptime`

Package routes protected by the same web boundary:
- `/{HORIZON_PATH}` default: `/horizon`
- `/{PULSE_PATH}` default: `/pulse`

## Access Model

Monitoring access is restricted to active web-authenticated users who also pass the web superuser gate.

Allowed access sources:
- `iam_users.user_type = super_admin`
- existing `super_admin` role code
- `is_system = true`
- config allowlist via `IAM_WEB_SUPERUSER_EMAILS`
- config allowlist via `IAM_WEB_SUPERUSER_USERNAMES`

No new IAM permission seed data is introduced for this monitoring surface.

## Required Environment Variables

Minimum variables for this feature:
- `IAM_WEB_MONITORING_ENABLED`
- `IAM_WEB_SUPERUSER_ROLE_CODES`
- `IAM_WEB_SUPERUSER_EMAILS`
- `IAM_WEB_SUPERUSER_USERNAMES`
- `HORIZON_ENABLED`
- `HORIZON_PATH`
- `PULSE_ENABLED`
- `PULSE_PATH`
- `SENTRY_LARAVEL_DSN`
- `SENTRY_TRACES_SAMPLE_RATE`
- `SENTRY_PROFILES_SAMPLE_RATE`
- `IAM_SENTRY_TEST_EVENT_ENABLED`
- `UPTIME_KUMA_ENABLED`
- `UPTIME_KUMA_PUBLIC_STATUS_URL`
- `UPTIME_KUMA_API_URL`
- `UPTIME_KUMA_API_TOKEN`
- `UPTIME_KUMA_CACHE_TTL_SECONDS`

See [deployment.md](/Data/www/ai-assisted/smartkampus/backend/docs/iam/web-monitoring/deployment.md) for rollout steps and [security-checklist.md](/Data/www/ai-assisted/smartkampus/backend/docs/iam/web-monitoring/security-checklist.md) for hardening checks.
