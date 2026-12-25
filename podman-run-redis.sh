#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${SCRIPT_DIR}/.env-redis"
APP_ENV_FILE="${SCRIPT_DIR}/.env"
BUILD_CONTEXT="${SCRIPT_DIR}/containers/redis"
BUILD_IMAGE=false

if [[ "${1:-}" == "--build" ]]; then
  BUILD_IMAGE=true
elif [[ $# -gt 0 ]]; then
  echo "Usage: $0 [--build]" >&2
  exit 2
fi

PODMAN=(podman)

if [[ -n "${PODMAN_STORAGE_ROOT:-}" ]]; then
  PODMAN+=(--root "${PODMAN_STORAGE_ROOT}")
fi

if [[ -n "${PODMAN_RUN_ROOT:-}" ]]; then
  PODMAN+=(--runroot "${PODMAN_RUN_ROOT}")
fi

if [[ ! -f "${ENV_FILE}" ]]; then
  echo "Redis environment file not found: ${ENV_FILE}" >&2
  exit 1
fi

env_value() {
  local file="$1"
  local key="$2"

  awk -F= -v key="${key}" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' "${file}"
}

IMAGE_NAME="$(env_value "${ENV_FILE}" IMAGE_NAME)"
CONTAINER_NAME="$(env_value "${ENV_FILE}" CONTAINER_NAME)"
NETWORK_NAME="$(env_value "${ENV_FILE}" NETWORK_NAME)"
VOLUME_NAME="$(env_value "${ENV_FILE}" VOLUME_NAME)"
HOST_PORT="$(env_value "${ENV_FILE}" HOST_PORT)"
REDIS_PASSWORD="$(env_value "${ENV_FILE}" REDIS_PASSWORD)"

IMAGE_NAME="${IMAGE_NAME:-superapps-redis:7}"
CONTAINER_NAME="${CONTAINER_NAME:-redis-superapps-kampus}"
NETWORK_NAME="${NETWORK_NAME:-cema-net}"
VOLUME_NAME="${VOLUME_NAME:-redisvol-superapps-kampus}"
HOST_PORT="${HOST_PORT:-6379}"

if [[ -z "${REDIS_PASSWORD}" ]]; then
  echo "REDIS_PASSWORD must be configured in ${ENV_FILE}." >&2
  exit 1
fi

if [[ -f "${APP_ENV_FILE}" ]]; then
  APP_REDIS_PASSWORD="$(env_value "${APP_ENV_FILE}" REDIS_PASSWORD)"

  if [[ "${APP_REDIS_PASSWORD}" != "${REDIS_PASSWORD}" ]]; then
    echo "Redis password mismatch between .env and .env-redis." >&2
    exit 1
  fi
fi

"${PODMAN[@]}" network exists "${NETWORK_NAME}" || "${PODMAN[@]}" network create "${NETWORK_NAME}"
"${PODMAN[@]}" volume exists "${VOLUME_NAME}" || "${PODMAN[@]}" volume create "${VOLUME_NAME}"

if [[ "${BUILD_IMAGE}" == true ]] || ! "${PODMAN[@]}" image exists "${IMAGE_NAME}"; then
  "${PODMAN[@]}" build --format docker --tag "${IMAGE_NAME}" --file "${BUILD_CONTEXT}/Containerfile" "${BUILD_CONTEXT}"
fi

"${PODMAN[@]}" run -d \
  --name "${CONTAINER_NAME}" \
  --network "${NETWORK_NAME}" \
  --restart=unless-stopped \
  --env-file "${ENV_FILE}" \
  -p "127.0.0.1:${HOST_PORT}:6379" \
  -v "${VOLUME_NAME}:/data" \
  --replace \
  "${IMAGE_NAME}" \
  sh -eu -c '
    case "${REDIS_ENABLE_AOF:-true}" in
      1|true|TRUE|yes|YES|on|ON) appendonly=yes ;;
      *) appendonly=no ;;
    esac

    set -- redis-server /usr/local/etc/redis/redis.conf \
      --appendonly "${appendonly}" \
      --maxmemory "${REDIS_MAXMEMORY:-2048mb}" \
      --maxmemory-policy "${REDIS_MAXMEMORY_POLICY:-allkeys-lru}" \
      --requirepass "${REDIS_PASSWORD}"

    case "${REDIS_ENABLE_RDB:-false}" in
      1|true|TRUE|yes|YES|on|ON) ;;
      *) set -- "$@" --save "" ;;
    esac

    exec "$@"
  '

for attempt in $(seq 1 30); do
  if "${PODMAN[@]}" exec "${CONTAINER_NAME}" sh -ec 'REDISCLI_AUTH="$REDIS_PASSWORD" redis-cli -h 127.0.0.1 -p 6379 ping | grep -q PONG'; then
    echo "Redis is ready: ${CONTAINER_NAME}"
    exit 0
  fi

  sleep 1
done

echo "Redis failed its readiness check: ${CONTAINER_NAME}" >&2
exit 1
