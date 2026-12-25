#!/usr/bin/env bash
set -euo pipefail

require_value() {
    local name="$1"
    local value="${!name:-}"

    if [[ -z "$value" || "$value" == "change-me" || "$value" == *'${'* ]]; then
        echo "Invalid or missing MongoDB environment variable: ${name}" >&2
        exit 1
    fi
}

require_uint() {
    local name="$1"
    local value="${!name:-}"

    if [[ ! "$value" =~ ^[0-9]+$ ]]; then
        echo "MongoDB environment variable ${name} must be an unsigned integer." >&2
        exit 1
    fi
}

require_decimal() {
    local name="$1"
    local value="${!name:-}"

    if [[ ! "$value" =~ ^[0-9]+([.][0-9]+)?$ ]]; then
        echo "MongoDB environment variable ${name} must be a positive number." >&2
        exit 1
    fi
}

require_bool() {
    local name="$1"
    local value="${!name:-}"

    if [[ ! "$value" =~ ^(true|false)$ ]]; then
        echo "MongoDB environment variable ${name} must be true or false." >&2
        exit 1
    fi
}

require_value MONGO_INITDB_ROOT_USERNAME
require_value MONGO_INITDB_ROOT_PASSWORD
require_value MONGO_APP_DATABASE
require_value MONGO_APP_USERNAME
require_value MONGO_APP_PASSWORD
require_uint MONGO_PORT
require_uint MONGO_MAX_INCOMING_CONNECTIONS
require_decimal MONGO_WIREDTIGER_CACHE_SIZE_GB
require_uint MONGO_SLOW_OP_THRESHOLD_MS
require_uint MONGO_MAX_TRANSACTION_LOCK_REQUEST_TIMEOUT_MS
require_bool MONGO_AUTH_ENABLED
require_bool MONGO_WIREDTIGER_INDEX_PREFIX_COMPRESSION
require_bool MONGO_WIREDTIGER_DIRECTORY_FOR_INDEXES

if [[ ! "${MONGO_BIND_IP:-}" =~ ^[0-9A-Fa-f:.,]+$ ]]; then
    echo "MONGO_BIND_IP contains unsupported characters." >&2
    exit 1
fi

case "${MONGO_OPERATION_PROFILING_MODE}" in
    off|slowOp|all) ;;
    *)
        echo "MONGO_OPERATION_PROFILING_MODE must be off, slowOp, or all." >&2
        exit 1
        ;;
esac

case "${MONGO_WIREDTIGER_COLLECTION_BLOCK_COMPRESSOR}" in
    none|snappy|zlib|zstd) ;;
    *)
        echo "Unsupported WiredTiger collection compressor." >&2
        exit 1
        ;;
esac

case "${MONGO_WIREDTIGER_JOURNAL_COMPRESSOR}" in
    none|snappy|zlib|zstd) ;;
    *)
        echo "Unsupported WiredTiger journal compressor." >&2
        exit 1
        ;;
esac

config_dir="${MONGO_CONFIG_DIR:-/etc/mongo}"
db_path="${MONGO_DB_PATH:-/data/db}"
final_config="${config_dir}/mongod.conf"
authorization="enabled"

if [[ "${MONGO_AUTH_ENABLED}" != "true" ]]; then
    authorization="disabled"
fi

mkdir -p "$config_dir" "$db_path" /data/configdb

cat > "$final_config" <<EOF
net:
  port: ${MONGO_PORT}
  bindIp: "${MONGO_BIND_IP:-0.0.0.0}"
  maxIncomingConnections: ${MONGO_MAX_INCOMING_CONNECTIONS}

storage:
  dbPath: "${db_path}"
  wiredTiger:
    engineConfig:
      cacheSizeGB: ${MONGO_WIREDTIGER_CACHE_SIZE_GB}
      journalCompressor: "${MONGO_WIREDTIGER_JOURNAL_COMPRESSOR}"
      directoryForIndexes: ${MONGO_WIREDTIGER_DIRECTORY_FOR_INDEXES}
    collectionConfig:
      blockCompressor: "${MONGO_WIREDTIGER_COLLECTION_BLOCK_COMPRESSOR}"
    indexConfig:
      prefixCompression: ${MONGO_WIREDTIGER_INDEX_PREFIX_COMPRESSION}

security:
  authorization: "${authorization}"

operationProfiling:
  mode: "${MONGO_OPERATION_PROFILING_MODE}"
  slowOpThresholdMs: ${MONGO_SLOW_OP_THRESHOLD_MS}

setParameter:
  maxTransactionLockRequestTimeoutMillis: ${MONGO_MAX_TRANSACTION_LOCK_REQUEST_TIMEOUT_MS}

processManagement:
  timeZoneInfo: /usr/share/zoneinfo
EOF

if [[ -n "${MONGO_REPLICA_SET_NAME:-}" ]]; then
    if [[ ! "${MONGO_REPLICA_SET_NAME}" =~ ^[A-Za-z0-9_-]+$ ]]; then
        echo "MONGO_REPLICA_SET_NAME contains unsupported characters." >&2
        exit 1
    fi

    cat >> "$final_config" <<EOF

replication:
  replSetName: "${MONGO_REPLICA_SET_NAME}"
EOF
fi

chown -R mongodb:mongodb "$config_dir" "$db_path" /data/configdb 2>/dev/null || true
chmod 0644 "$final_config"

if [[ "${1:-}" == "mongod" ]]; then
    has_config=false

    for argument in "$@"; do
        if [[ "$argument" == "--config" || "$argument" == "-f" || "$argument" == --config=* ]]; then
            has_config=true
            break
        fi
    done

    if [[ "$has_config" == false ]]; then
        set -- "$@" --config "$final_config"
    fi
fi

exec docker-entrypoint.sh "$@"
