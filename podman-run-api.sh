#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
IMAGE_NAME="${IMAGE_NAME:-localhost/superapps-nginx-php:8.4}"
CONTAINER_NAME="${CONTAINER_NAME:-superapps-kampus}"
NETWORK_NAME="${NETWORK_NAME:-cema-net}"
ENV_FILE="${SCRIPT_DIR}/.env"
REDIS_ENV_FILE="${SCRIPT_DIR}/.env-redis"
MONGO_ENV_FILE="${SCRIPT_DIR}/.env-mongo"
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

env_value() {
  local file="$1"
  local key="$2"

  awk -F= -v key="${key}" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' "${file}"
}

if [[ -f "${REDIS_ENV_FILE}" ]]; then
  APP_REDIS_PASSWORD="$(env_value "${ENV_FILE}" REDIS_PASSWORD)"
  SERVER_REDIS_PASSWORD="$(env_value "${REDIS_ENV_FILE}" REDIS_PASSWORD)"

  if [[ -z "${APP_REDIS_PASSWORD}" || "${APP_REDIS_PASSWORD}" != "${SERVER_REDIS_PASSWORD}" ]]; then
    echo "Redis password mismatch between .env and .env-redis." >&2
    exit 1
  fi
fi

if [[ -f "${MONGO_ENV_FILE}" ]]; then
  APP_MONGO_HOST="$(env_value "${ENV_FILE}" MONGODB_HOST)"
  APP_MONGO_PORT="$(env_value "${ENV_FILE}" MONGODB_PORT)"
  APP_MONGO_DATABASE="$(env_value "${ENV_FILE}" MONGODB_DATABASE)"
  APP_MONGO_USERNAME="$(env_value "${ENV_FILE}" MONGODB_USERNAME)"
  APP_MONGO_PASSWORD="$(env_value "${ENV_FILE}" MONGODB_PASSWORD)"
  APP_MONGO_AUTH_DATABASE="$(env_value "${ENV_FILE}" MONGODB_AUTH_DATABASE)"
  APP_MONGO_URI="$(env_value "${ENV_FILE}" MONGODB_URI)"
  SERVER_MONGO_CONTAINER="$(env_value "${MONGO_ENV_FILE}" CONTAINER_NAME)"
  SERVER_MONGO_PORT="$(env_value "${MONGO_ENV_FILE}" MONGO_PORT)"
  SERVER_MONGO_DATABASE="$(env_value "${MONGO_ENV_FILE}" MONGO_APP_DATABASE)"
  SERVER_MONGO_USERNAME="$(env_value "${MONGO_ENV_FILE}" MONGO_APP_USERNAME)"
  SERVER_MONGO_PASSWORD="$(env_value "${MONGO_ENV_FILE}" MONGO_APP_PASSWORD)"

  SERVER_MONGO_CONTAINER="${SERVER_MONGO_CONTAINER:-mongo-superapps-kampus}"
  SERVER_MONGO_PORT="${SERVER_MONGO_PORT:-27017}"

  if [[ -n "${APP_MONGO_URI}" && "${APP_MONGO_URI}" != "null" ]]; then
    echo "MONGODB_URI must be null when individual MONGODB_* settings are used." >&2
    exit 1
  fi

  if [[ "${APP_MONGO_HOST}" != "${SERVER_MONGO_CONTAINER}" ||
        "${APP_MONGO_PORT}" != "${SERVER_MONGO_PORT}" ||
        "${APP_MONGO_DATABASE}" != "${SERVER_MONGO_DATABASE}" ||
        "${APP_MONGO_USERNAME}" != "${SERVER_MONGO_USERNAME}" ||
        "${APP_MONGO_PASSWORD}" != "${SERVER_MONGO_PASSWORD}" ||
        "${APP_MONGO_AUTH_DATABASE}" != "${SERVER_MONGO_DATABASE}" ]]; then
    echo "MongoDB configuration mismatch between .env and .env-mongo." >&2
    exit 1
  fi
fi

"${PODMAN[@]}" network exists "${NETWORK_NAME}" || "${PODMAN[@]}" network create "${NETWORK_NAME}"

if ! "${PODMAN[@]}" image exists "${IMAGE_NAME}"; then
  echo "Application image is not available: ${IMAGE_NAME}" >&2
  exit 1
fi

"${PODMAN[@]}" run -d \
  --name "${CONTAINER_NAME}" \
  --network "${NETWORK_NAME}" \
  --restart=unless-stopped \
  -v apivol-superapps-kampus:/var/www/html/storage \
  --env-file "${ENV_FILE}" \
  -p 8080:8080 \
  -v "${SCRIPT_DIR}:/var/www/html" \
  --replace \
  "${IMAGE_NAME}"

APP_READY=false

for attempt in $(seq 1 30); do
  if "${PODMAN[@]}" exec "${CONTAINER_NAME}" php artisan about >/dev/null 2>&1; then
    APP_READY=true
    break
  fi

  sleep 1
done

if [[ "${APP_READY}" != "true" ]]; then
  echo "Application failed its readiness check: ${CONTAINER_NAME}" >&2
  exit 1
fi

PASSPORT_PUBLIC_KEY="${SCRIPT_DIR}/storage/oauth-public.key"
PASSPORT_PRIVATE_KEY="${SCRIPT_DIR}/storage/oauth-private.key"

if [[ ! -s "${PASSPORT_PUBLIC_KEY}" || ! -s "${PASSPORT_PRIVATE_KEY}" ]]; then
  if [[ -e "${PASSPORT_PUBLIC_KEY}" || -e "${PASSPORT_PRIVATE_KEY}" ]]; then
    echo "Passport key pair is incomplete; regenerating both keys."
  else
    echo "Passport key pair is missing; generating keys."
  fi

  "${PODMAN[@]}" exec --user app "${CONTAINER_NAME}" \
    php artisan passport:keys --force --no-interaction

  if [[ ! -s "${PASSPORT_PUBLIC_KEY}" || ! -s "${PASSPORT_PRIVATE_KEY}" ]]; then
    echo "Passport key generation did not create both storage key files." >&2
    exit 1
  fi
fi

if [[ "$(env_value "${ENV_FILE}" CHAT_REALTIME_ENABLED)" == "true" &&
      "$(env_value "${ENV_FILE}" CHAT_BROADCAST_CONNECTION)" == "reverb" ]]; then
  "${SCRIPT_DIR}/podman-run-reverb.sh"
fi

if [[ "$(env_value "${ENV_FILE}" QUEUE_CONNECTION)" == "redis" ]]; then
  "${SCRIPT_DIR}/podman-run-workers.sh"
fi

echo "Application is ready: ${CONTAINER_NAME}"
