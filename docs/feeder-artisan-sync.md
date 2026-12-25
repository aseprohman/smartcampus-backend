# Feeder FastAPI Artisan Client

The command runs the two-stage FastAPI workflow:

```text
analysis -> READY resume -> execution
```

## Configuration

```dotenv
FEEDER_FASTAPI_URL=http://host.containers.internal:7070
FEEDER_FASTAPI_CONNECT_TIMEOUT=5
FEEDER_FASTAPI_TIMEOUT=15
FEEDER_FASTAPI_POLL_INTERVAL_MS=2000
FEEDER_FASTAPI_PROGRESS_INTERVAL_SECONDS=10
FEEDER_FASTAPI_MAX_WAIT_SECONDS=3600
FEEDER_FASTAPI_HMAC_ENABLED=false
FEEDER_FASTAPI_HMAC_SECRET=
```

While waiting for a batch job, Artisan prints its phase, completed/total batch
count, queued/running/failed batch count, and heartbeat at the configured
progress interval. This distinguishes a large nested sync from a stalled worker.

`host.containers.internal` is used when Laravel runs inside Podman and FastAPI
runs on the host. Use the FastAPI container/service hostname when both services
share a container network.

## Master-data synchronization

Analyze and execute with the latest snapshot that is at most 24 hours old:

```bash
podman exec superapps-kampus php artisan feeder:sync GetAgama
```

Force a new NeoFeeder snapshot:

```bash
podman exec superapps-kampus php artisan feeder:sync GetAgama --source=refresh
```

Only create the analysis resume:

```bash
podman exec superapps-kampus php artisan feeder:sync GetAgama --analyze-only
```

Submit the analysis child and return without polling:

```bash
podman exec superapps-kampus php artisan feeder:sync GetAgama --no-wait
```

## Transaction synchronization by academic year

Use the academic-year start for a single year. For example, `2018` represents
the 2018/2019 academic year:

```bash
podman exec superapps-kampus php artisan feeder:sync \
  GetAktivitasKuliahMahasiswa \
  --tahun=2018
```

Run one service sequentially for an inclusive year range:

```bash
podman exec superapps-kampus php artisan feeder:sync \
  GetKRSMahasiswa \
  --tahun-start=2018 \
  --tahun-end=2020 \
  --source=refresh
```

Run all transaction services in dependency order for the same range:

```bash
podman exec superapps-kampus php artisan feeder:sync-services \
  --type=trx \
  --mode=execute \
  --source=fresh \
  --tahun-start=2018 \
  --tahun-end=2020
```

`--tahun` cannot be combined with the range options. Both range boundaries must
be supplied, and start must not exceed end. Every year is sent to FastAPI as a
separate job and execution stops when one year fails. Multi-year ranges cannot
use `--no-wait` or one replay snapshot.

After ANALYZE reaches a READY resume, Artisan only creates an APPLY job when
`candidate_insert` or `candidate_update` is greater than zero. When both values
are zero, the year is reported as skipped successfully and range processing
continues to the next year.

For a direct transaction-service call, Artisan executes only the service named
in the command. Declared parent services are never started automatically. The
command prints the parent-service list before analysis and repeats an actionable
warning when analysis errors contain a missing reference. In that condition the
command stops before APPLY, so the parent can be synchronized manually before
retrying the requested service. Non-reference row errors keep the existing
partial-success behavior and must be reviewed from the job error endpoint.

When HMAC is enabled again, set the same secret in Laravel and FastAPI:

```dotenv
FEEDER_FASTAPI_HMAC_ENABLED=true
FEEDER_FASTAPI_HMAC_SECRET=<shared-secret>
```
