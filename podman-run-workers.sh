#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
IMAGE_NAME="${IMAGE_NAME:-localhost/superapps-nginx-php:8.4}"
CONTAINER_NAME="${HORIZON_CONTAINER_NAME:-horizon-superapps-kampus}"
NETWORK_NAME="${NETWORK_NAME:-cema-net}"
ENV_FILE="${SCRIPT_DIR}/.env"
PODMAN=(podman)

if [[ -n "${PODMAN_STORAGE_ROOT:-}" ]]; then
  PODMAN+=(--root "${PODMAN_STORAGE_ROOT}")
fi

if [[ -n "${PODMAN_RUN_ROOT:-}" ]]; then
  PODMAN+=(--runroot "${PODMAN_RUN_ROOT}")
fi

if [[ ! -f "${ENV_FILE}" ]]; then
  echo "Application environment file not found: ${ENV_FILE}" >&2
  exit 1
fi

"${PODMAN[@]}" network exists "${NETWORK_NAME}" || "${PODMAN[@]}" network create "${NETWORK_NAME}"

"${PODMAN[@]}" run -d \
  --name "${CONTAINER_NAME}" \
  --network "${NETWORK_NAME}" \
  --restart=unless-stopped \
  --env-file "${ENV_FILE}" \
  --entrypoint php \
  -v "${SCRIPT_DIR}:/var/www/html" \
  --replace \
  "${IMAGE_NAME}" \
  /var/www/html/artisan horizon \
  --no-interaction

for attempt in $(seq 1 30); do
  if "${PODMAN[@]}" exec "${CONTAINER_NAME}" php /var/www/html/artisan horizon:status \
    >/dev/null 2>&1; then
    echo "Horizon is ready: ${CONTAINER_NAME}"
    exit 0
  fi

  sleep 1
done

echo "Horizon failed its readiness check: ${CONTAINER_NAME}" >&2
exit 1
