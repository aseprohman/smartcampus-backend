#!/usr/bin/env bash
set -euo pipefail

DEFAULT_CONTAINER_NAME="mongo-superapps-kampus"
CONTAINER_NAME="${1:-${MONGO_CONTAINER_NAME:-$DEFAULT_CONTAINER_NAME}}"
PODMAN=(podman)

if [[ -n "${PODMAN_STORAGE_ROOT:-}" ]]; then
  PODMAN+=(--root "${PODMAN_STORAGE_ROOT}")
fi

if [[ -n "${PODMAN_RUN_ROOT:-}" ]]; then
  PODMAN+=(--runroot "${PODMAN_RUN_ROOT}")
fi

if ! "${PODMAN[@]}" container exists "$CONTAINER_NAME"; then
  echo "Error: container MongoDB [$CONTAINER_NAME] tidak ditemukan." >&2
  echo "Jalankan ./podman-run-mongo.sh terlebih dahulu." >&2
  exit 1
fi

if [[ "$("${PODMAN[@]}" inspect --format '{{.State.Running}}' "$CONTAINER_NAME")" != "true" ]]; then
  echo "Error: container MongoDB [$CONTAINER_NAME] tidak sedang berjalan." >&2
  echo "Jalankan: podman start $CONTAINER_NAME" >&2
  exit 1
fi

MONGOSH_SCRIPT='const databaseName = process.env.MONGO_APP_DATABASE || process.env.MONGODB_DATABASE || "superapps_kampus";
const targetDb = db.getSiblingDB(databaseName);
const collections = targetDb.getCollectionNames().sort();

print("Database   : " + databaseName);
print("Collection : " + collections.length);
print("");

if (collections.length === 0) {
    print("Tidak ada collection.");
} else {
    collections.forEach((name, index) => {
        print(String(index + 1).padStart(2, " ") + ". " + name);
    });
}'

"${PODMAN[@]}" exec "$CONTAINER_NAME" sh -lc '
  : "${MONGO_APP_DATABASE:?MONGO_APP_DATABASE tidak tersedia di environment container}"
  : "${MONGO_APP_USERNAME:?MONGO_APP_USERNAME tidak tersedia di environment container}"
  : "${MONGO_APP_PASSWORD:?MONGO_APP_PASSWORD tidak tersedia di environment container}"

  exec mongosh \
    --quiet \
    --host 127.0.0.1 \
    --port "${MONGO_PORT:-27017}" \
    --username "$MONGO_APP_USERNAME" \
    --password "$MONGO_APP_PASSWORD" \
    --authenticationDatabase "$MONGO_APP_DATABASE" \
    --eval "$1"
' sh "$MONGOSH_SCRIPT"
