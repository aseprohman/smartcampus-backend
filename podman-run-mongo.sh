#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
ENV_FILE="${SCRIPT_DIR}/.env-mongo"
APP_ENV_FILE="${SCRIPT_DIR}/.env"
BUILD_CONTEXT="${SCRIPT_DIR}/containers/mongodb"
INIT_SCRIPT="${SCRIPT_DIR}/database/mongodb/init-collections.js"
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
  echo "MongoDB environment file not found: ${ENV_FILE}" >&2
  exit 1
fi

env_value() {
  local file="$1"
  local key="$2"

  awk -F= -v key="${key}" '$1 == key { sub(/^[^=]*=/, ""); print; exit }' "${file}"
}

require_value() {
  local name="$1"
  local value="$2"

  if [[ -z "${value}" || "${value}" == "change-me" || "${value}" == *'${'* ]]; then
    echo "Invalid or missing ${name} in ${ENV_FILE}." >&2
    exit 1
  fi
}

IMAGE_NAME="$(env_value "${ENV_FILE}" IMAGE_NAME)"
CONTAINER_NAME="$(env_value "${ENV_FILE}" CONTAINER_NAME)"
NETWORK_NAME="$(env_value "${ENV_FILE}" NETWORK_NAME)"
VOLUME_NAME="$(env_value "${ENV_FILE}" VOLUME_NAME)"
CONFIG_VOLUME_NAME="$(env_value "${ENV_FILE}" CONFIG_VOLUME_NAME)"
HOST_PORT="$(env_value "${ENV_FILE}" HOST_PORT)"
MONGO_PORT="$(env_value "${ENV_FILE}" MONGO_PORT)"
MONGO_APP_DATABASE="$(env_value "${ENV_FILE}" MONGO_APP_DATABASE)"
MONGO_APP_USERNAME="$(env_value "${ENV_FILE}" MONGO_APP_USERNAME)"
MONGO_APP_PASSWORD="$(env_value "${ENV_FILE}" MONGO_APP_PASSWORD)"
MONGO_ROOT_USERNAME="$(env_value "${ENV_FILE}" MONGO_INITDB_ROOT_USERNAME)"
MONGO_ROOT_PASSWORD="$(env_value "${ENV_FILE}" MONGO_INITDB_ROOT_PASSWORD)"

IMAGE_NAME="${IMAGE_NAME:-superapps-mongodb:8.2}"
CONTAINER_NAME="${CONTAINER_NAME:-mongo-superapps-kampus}"
NETWORK_NAME="${NETWORK_NAME:-cema-net}"
VOLUME_NAME="${VOLUME_NAME:-mongovol-superapps-kampus}"
CONFIG_VOLUME_NAME="${CONFIG_VOLUME_NAME:-mongoconfigvol-superapps-kampus}"
HOST_PORT="${HOST_PORT:-27017}"
MONGO_PORT="${MONGO_PORT:-27017}"

require_value MONGO_INITDB_ROOT_USERNAME "${MONGO_ROOT_USERNAME}"
require_value MONGO_INITDB_ROOT_PASSWORD "${MONGO_ROOT_PASSWORD}"
require_value MONGO_APP_DATABASE "${MONGO_APP_DATABASE}"
require_value MONGO_APP_USERNAME "${MONGO_APP_USERNAME}"
require_value MONGO_APP_PASSWORD "${MONGO_APP_PASSWORD}"

if [[ ! "${HOST_PORT}" =~ ^[0-9]+$ || ! "${MONGO_PORT}" =~ ^[0-9]+$ ]]; then
  echo "HOST_PORT and MONGO_PORT must be unsigned integers." >&2
  exit 1
fi

if [[ -f "${APP_ENV_FILE}" ]]; then
  APP_MONGO_HOST="$(env_value "${APP_ENV_FILE}" MONGODB_HOST)"
  APP_MONGO_PORT="$(env_value "${APP_ENV_FILE}" MONGODB_PORT)"
  APP_MONGO_DATABASE="$(env_value "${APP_ENV_FILE}" MONGODB_DATABASE)"
  APP_MONGO_USERNAME="$(env_value "${APP_ENV_FILE}" MONGODB_USERNAME)"
  APP_MONGO_PASSWORD="$(env_value "${APP_ENV_FILE}" MONGODB_PASSWORD)"
  APP_MONGO_AUTH_DATABASE="$(env_value "${APP_ENV_FILE}" MONGODB_AUTH_DATABASE)"
  APP_MONGO_URI="$(env_value "${APP_ENV_FILE}" MONGODB_URI)"

  if [[ -n "${APP_MONGO_URI}" && "${APP_MONGO_URI}" != "null" ]]; then
    if [[ "${APP_MONGO_URI}" == *'${'* ]]; then
      echo "MONGODB_URI contains literal placeholders; podman --env-file does not interpolate them." >&2
    else
      echo "MONGODB_URI must be null when individual MONGODB_* settings are used." >&2
    fi
    exit 1
  fi

  if [[ "${APP_MONGO_HOST}" != "${CONTAINER_NAME}" ||
        "${APP_MONGO_PORT}" != "${MONGO_PORT}" ||
        "${APP_MONGO_DATABASE}" != "${MONGO_APP_DATABASE}" ||
        "${APP_MONGO_USERNAME}" != "${MONGO_APP_USERNAME}" ||
        "${APP_MONGO_PASSWORD}" != "${MONGO_APP_PASSWORD}" ||
        "${APP_MONGO_AUTH_DATABASE}" != "${MONGO_APP_DATABASE}" ]]; then
    echo "MongoDB configuration mismatch between .env and .env-mongo." >&2
    exit 1
  fi
fi

"${PODMAN[@]}" network exists "${NETWORK_NAME}" || "${PODMAN[@]}" network create "${NETWORK_NAME}"
"${PODMAN[@]}" volume exists "${VOLUME_NAME}" || "${PODMAN[@]}" volume create "${VOLUME_NAME}"
"${PODMAN[@]}" volume exists "${CONFIG_VOLUME_NAME}" || "${PODMAN[@]}" volume create "${CONFIG_VOLUME_NAME}"

if [[ "${BUILD_IMAGE}" == true ]] || ! "${PODMAN[@]}" image exists "${IMAGE_NAME}"; then
  "${PODMAN[@]}" build --format docker --tag "${IMAGE_NAME}" --file "${BUILD_CONTEXT}/Containerfile" "${BUILD_CONTEXT}"
fi

"${PODMAN[@]}" run -d \
  --name "${CONTAINER_NAME}" \
  --network "${NETWORK_NAME}" \
  --restart=unless-stopped \
  --env-file "${ENV_FILE}" \
  -p "127.0.0.1:${HOST_PORT}:${MONGO_PORT}" \
  -v "${VOLUME_NAME}:/data/db" \
  -v "${CONFIG_VOLUME_NAME}:/data/configdb" \
  --replace \
  "${IMAGE_NAME}"

for attempt in $(seq 1 60); do
  if "${PODMAN[@]}" exec "${CONTAINER_NAME}" sh -ec '
    exec mongosh --quiet \
      --host 127.0.0.1 \
      --port "${MONGO_PORT:-27017}" \
      --username "$MONGO_APP_USERNAME" \
      --password "$MONGO_APP_PASSWORD" \
      --authenticationDatabase "$MONGO_APP_DATABASE" \
      --eval "quit(db.runCommand({ ping: 1 }).ok ? 0 : 1)"
  ' >/dev/null 2>&1; then
    echo "MongoDB is ready: ${CONTAINER_NAME}"

    if [[ -f "${INIT_SCRIPT}" ]]; then
      "${PODMAN[@]}" exec -i "${CONTAINER_NAME}" sh -ec '
        exec mongosh --quiet \
          --host 127.0.0.1 \
          --port "${MONGO_PORT:-27017}" \
          --username "$MONGO_APP_USERNAME" \
          --password "$MONGO_APP_PASSWORD" \
          --authenticationDatabase "$MONGO_APP_DATABASE" \
          --file /dev/stdin
      ' < "${INIT_SCRIPT}"
    fi

    exit 0
  fi

  sleep 1
done

echo "MongoDB failed its authenticated readiness check: ${CONTAINER_NAME}" >&2
exit 1
