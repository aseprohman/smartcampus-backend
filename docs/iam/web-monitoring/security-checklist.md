# IAM Web Monitoring Security Checklist

Use this checklist before enabling the monitoring surface in shared or production environments.

## Guard Boundary

- Confirm `/api/iam/*` remains on `auth:api`.
- Confirm `/iam/*`, `/horizon`, and `/pulse` require `auth:web`.
- Confirm bearer tokens alone cannot access monitoring routes.
- Confirm guest access is limited to `GET /iam/login` and `POST /iam/login`.

## Access Restrictions

- Confirm only active users can access monitoring pages.
- Confirm only superuser users or explicit config allowlists can pass the web gate.
- Confirm no new monitoring permissions or seed changes were introduced.

## Secrets and Sensitive Data

- Confirm `SENTRY_LARAVEL_DSN` is not committed.
- Confirm `UPTIME_KUMA_API_TOKEN` is not rendered in Blade or logs.
- Confirm Sentry `send_default_pii` remains disabled unless explicitly reviewed.
- Confirm no Redis values, OAuth secrets, or raw credentials are exposed by UI.

## Package Surface

- Confirm Horizon path is internal-only and protected by web middleware.
- Confirm Pulse path is internal-only and protected by web middleware.
- Confirm the Sentry test-event button stays disabled in production by default.
- Confirm Uptime Kuma status remains read-only.

## Skipped Scope Validation

Verify these routes and capabilities do not exist:
- Redis debug page
- queue or job control page
- permission seed management page
- MongoDB monitoring extensions introduced by this task pack

## Operational Hardening

- Confirm HTTPS and trusted internal network controls are in place.
- Confirm session cookie settings match deployment requirements.
- Confirm route and config caches were refreshed after env changes.
- Confirm Horizon and scheduler processes are supervised separately from web workers.
