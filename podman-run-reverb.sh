#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
IMAGE_NAME="${IMAGE_NAME:-localhost/superapps-nginx-php:8.4}"
CONTAINER_NAME="${REVERB_CONTAINER_NAME:-reverb-superapps-kampus}"
NETWORK_NAME="${NETWORK_NAME:-cema-net}"
ENV_FILE="${SCRIPT_DIR}/.env"
PODMAN=(podman)

if [[ -n "${PODMAN_STORAGE_ROOT:-}" ]]; then
  PODMAN+=(--root "${PODMAN_STORAGE_ROOT}")
fi

if [[ -n "${PODMAN_RUN_ROOT:-}" ]]; then
  PODMAN+=(--runroot "${PODMAN_RUN_ROOT}")
fi

env_value() {
  local file="$1"
  local key="$2"

  awk -F= -v key="${key}" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' "${file}"
}

if [[ ! -f "${ENV_FILE}" ]]; then
  echo "Application environment file not found: ${ENV_FILE}" >&2
  exit 1
fi

REVERB_APP_KEY_VALUE="$(env_value "${ENV_FILE}" REVERB_APP_KEY)"
REVERB_APP_SECRET_VALUE="$(env_value "${ENV_FILE}" REVERB_APP_SECRET)"
REVERB_SERVER_PORT_VALUE="$(env_value "${ENV_FILE}" REVERB_SERVER_PORT)"
REVERB_SERVER_PORT_VALUE="${REVERB_SERVER_PORT_VALUE:-8081}"

if [[ -z "${REVERB_APP_KEY_VALUE}" || -z "${REVERB_APP_SECRET_VALUE}" ]]; then
  echo "REVERB_APP_KEY and REVERB_APP_SECRET must be configured." >&2
  exit 1
fi

"${PODMAN[@]}" network exists "${NETWORK_NAME}" || "${PODMAN[@]}" network create "${NETWORK_NAME}"

"${PODMAN[@]}" run -d \
  --name "${CONTAINER_NAME}" \
  --network "${NETWORK_NAME}" \
  --restart=unless-stopped \
  --env-file "${ENV_FILE}" \
  --entrypoint php \
  -p "${REVERB_SERVER_PORT_VALUE}:${REVERB_SERVER_PORT_VALUE}" \
  -v "${SCRIPT_DIR}:/var/www/html" \
  --replace \
  "${IMAGE_NAME}" \
  /var/www/html/artisan reverb:start \
  --host=0.0.0.0 \
  --port="${REVERB_SERVER_PORT_VALUE}" \
  --no-interaction

for attempt in $(seq 1 30); do
  if "${PODMAN[@]}" exec "${CONTAINER_NAME}" php -r \
    '$socket = @fsockopen("127.0.0.1", (int) getenv("REVERB_SERVER_PORT"), $errorCode, $errorMessage, 1); exit(is_resource($socket) ? 0 : 1);' \
    >/dev/null 2>&1; then
    echo "Reverb is ready: ${CONTAINER_NAME}:${REVERB_SERVER_PORT_VALUE}"
    exit 0
  fi

  sleep 1
done

echo "Reverb failed its readiness check: ${CONTAINER_NAME}" >&2
exit 1
