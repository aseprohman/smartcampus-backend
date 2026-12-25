#!/usr/bin/env bash
set -euo pipefail

IMAGE_NAME="superapps-pgbouncer:18"
CONTAINER_NAME="pg-superapps-kampus"
VOLUME_NAME="pgvol-superapps-kampus"


podman run -itd --name "$CONTAINER_NAME" \
    --network cema-net --restart unless-stopped \
    --env-file .env-postgres -p 5435:5432 \
    -v "${VOLUME_NAME}:/var/lib/postgresql/18/data" \
    --replace  "$IMAGE_NAME"