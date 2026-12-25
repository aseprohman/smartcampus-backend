#!/usr/bin/env bash

set -euo pipefail

DEFAULT_CONTAINER_NAME="mongo-superapps-kampus"
container_name="${MONGO_CONTAINER_NAME:-$DEFAULT_CONTAINER_NAME}"
apply_reset="false"
before_date=""

usage() {
  cat <<'EOF'
Usage: ./reset-document-mongo.sh [options]

Lists or deletes document parser collections in MongoDB. The target is every
collection whose name starts with document_ (for example document_parse_jobs,
document_parsed, and document_chunks).

Options:
  --apply                 Permanently delete matched documents.
  --before YYYY-MM-DD     Restrict to documents created before midnight WIB
                          on the supplied date.
  --container NAME        MongoDB container name.
  -h, --help              Show this help.

Examples:
  ./reset-document-mongo.sh
  ./reset-document-mongo.sh --before 2026-08-08
  ./reset-document-mongo.sh --before 2026-08-08 --apply
  ./reset-document-mongo.sh --apply
EOF
}

while (($# > 0)); do
  case "$1" in
    --apply) apply_reset="true"; shift ;;
    --before)
      [[ -n "${2:-}" ]] || { echo "Nilai --before wajib diisi." >&2; exit 2; }
      before_date="$2"
      shift 2
      ;;
    --before=*) before_date="${1#--before=}"; shift ;;
    --container)
      [[ -n "${2:-}" ]] || { echo "Nilai --container wajib diisi." >&2; exit 2; }
      container_name="$2"
      shift 2
      ;;
    --container=*) container_name="${1#--container=}"; shift ;;
    -h|--help) usage; exit 0 ;;
    *) echo "Option tidak dikenal: $1" >&2; usage >&2; exit 2 ;;
  esac
done

if [[ -n "$before_date" && ! "$before_date" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]]; then
  echo "Format --before harus YYYY-MM-DD." >&2
  exit 2
fi

if ! podman container exists "$container_name"; then
  echo "Container MongoDB [$container_name] tidak ditemukan." >&2
  exit 1
fi

if [[ "$(podman inspect --format '{{.State.Running}}' "$container_name")" != "true" ]]; then
  echo "Container MongoDB [$container_name] tidak sedang berjalan." >&2
  exit 1
fi

mongo_script='const databaseName = process.env.MONGO_APP_DATABASE;
const applyReset = process.env.RESET_DOCUMENT_APPLY === "true";
const beforeDateValue = process.env.RESET_DOCUMENT_BEFORE || "";
const targetDb = db.getSiblingDB(databaseName);
const filter = beforeDateValue
  ? { created_at: { $lt: new Date(`${beforeDateValue}T00:00:00+07:00`) } }
  : {};
const collections = targetDb.getCollectionNames().filter((name) => name.startsWith("document_")).sort();

print(`Database: ${databaseName}`);
print(`Mode: ${applyReset ? "APPLY" : "DRY RUN"}`);
print(`Filter: ${beforeDateValue ? `created_at < ${beforeDateValue} 00:00:00 WIB` : "all documents"}`);

if (collections.length === 0) {
  print("Tidak ada collection document_*.");
  quit(0);
}

let total = 0;
for (const collectionName of collections) {
  const collection = targetDb.getCollection(collectionName);
  const matched = collection.countDocuments(filter);
  total += matched;
  if (applyReset && matched > 0) {
    const result = collection.deleteMany(filter);
    print(`${collectionName}: ${result.deletedCount} document dihapus`);
  } else {
    print(`${collectionName}: ${matched} kandidat`);
  }
}

print(`Total: ${total} document${applyReset ? " dihapus" : " akan dihapus dengan --apply"}`);'

podman exec \
  -e "RESET_DOCUMENT_APPLY=$apply_reset" \
  -e "RESET_DOCUMENT_BEFORE=$before_date" \
  "$container_name" sh -lc '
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
      "$MONGO_APP_DATABASE" \
      --eval "$1"
  ' sh "$mongo_script"
