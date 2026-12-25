/*
 * Bootstrap seluruh collection MongoDB yang digunakan/dikonfigurasi repo.
 *
 * Script ini idempotent:
 * - collection yang sudah ada tidak dibuat ulang;
 * - index dengan key pattern yang sama tidak dibuat ulang;
 * - data yang sudah ada tidak diubah atau dihapus.
 *
 * Nama database mengikuti MONGO_APP_DATABASE di container, lalu fallback ke
 * MONGODB_DATABASE dan default aplikasi `superapps_kampus`.
 *
 * Jalankan dari root repository:
 * podman exec -i mongo-superapps-kampus sh -lc 'mongosh --quiet --host 127.0.0.1 --port "${MONGO_PORT:-27017}" --username "$MONGO_APP_USERNAME" --password "$MONGO_APP_PASSWORD" --authenticationDatabase "$MONGO_APP_DATABASE" --file /dev/stdin' < database/mongodb/init-collections.js
 */

const databaseName = process.env.MONGO_APP_DATABASE
    || process.env.MONGODB_DATABASE
    || 'superapps_kampus';
const targetDb = db.getSiblingDB(databaseName);

const genericLogIndexDefinitions = [
    { key: { event_id: 1 }, suffix: 'event_id_index' },
    { key: { correlation_id: 1 }, suffix: 'correlation_id_index' },
    { key: { correlation_id: 1, created_at: 1 }, suffix: 'correlation_id_created_at_index' },
    { key: { module: 1 }, suffix: 'module_index' },
    { key: { 'actor.id': 1 }, suffix: 'actor_id_index' },
    { key: { 'entity.type': 1, 'entity.id': 1 }, suffix: 'entity_type_entity_id_index' },
    { key: { event_type: 1 }, suffix: 'event_type_index' },
    { key: { event_type: 1, status: 1, created_at: 1 }, suffix: 'event_type_status_created_at_index' },
    { key: { action: 1, created_at: 1 }, suffix: 'action_created_at_index' },
    { key: { status: 1 }, suffix: 'status_index' },
    { key: { created_at: 1 }, suffix: 'created_at_index' },
];

const apiRequestIndexDefinitions = [
    { key: { correlation_id: 1 }, options: { name: 'api_requests_correlation_id_unique', unique: true } },
    { key: { route_name: 1, ts: -1 }, options: { name: 'api_requests_route_name_ts_index' } },
    { key: { path: 1, ts: -1 }, options: { name: 'api_requests_path_ts_index' } },
    { key: { status: 1, ts: -1 }, options: { name: 'api_requests_status_ts_index' } },
    { key: { status_code: 1, ts: -1 }, options: { name: 'api_requests_status_code_ts_index' } },
    { key: { method: 1, ts: -1 }, options: { name: 'api_requests_method_ts_index' } },
    { key: { actor_id: 1, ts: -1 }, options: { name: 'api_requests_actor_id_ts_index' } },
];

const loginAttemptIndexDefinitions = [
    { key: { event_id: 1 }, options: { name: 'login_attempts_event_id_unique', unique: true } },
    { key: { correlation_id: 1 }, options: { name: 'login_attempts_correlation_id_index' } },
    { key: { identifier: 1, ts: -1 }, options: { name: 'login_attempts_identifier_ts_index' } },
    { key: { status: 1, ts: -1 }, options: { name: 'login_attempts_status_ts_index' } },
    { key: { user_id: 1, ts: -1 }, options: { name: 'login_attempts_user_id_ts_index' } },
    { key: { client_id: 1, ts: -1 }, options: { name: 'login_attempts_client_id_ts_index' } },
    { key: { name: 1, ts: -1 }, options: { name: 'login_attempts_name_ts_index' } },
];

const existingCollections = new Set(targetDb.getCollectionNames());
let createdCollectionCount = 0;
let createdIndexCount = 0;
let skippedIndexCount = 0;

function ensureCollection(name) {
    if (existingCollections.has(name)) {
        print(`[SKIP] collection ${name}`);
        return;
    }

    targetDb.createCollection(name);
    existingCollections.add(name);
    createdCollectionCount += 1;
    print(`[CREATE] collection ${name}`);
}

function keySignature(key) {
    return JSON.stringify(key);
}

function ensureIndex(collectionName, key, options) {
    const collection = targetDb.getCollection(collectionName);
    const existingIndexes = collection.getIndexes();
    const expectedSignature = keySignature(key);
    const expectedName = options && options.name ? options.name : null;
    const equivalentIndex = existingIndexes.find((index) => (
        (expectedName && index.name === expectedName)
        || keySignature(index.key) === expectedSignature
    ));

    if (equivalentIndex) {
        skippedIndexCount += 1;
        print(`[SKIP] index ${collectionName}.${equivalentIndex.name} (equivalent key pattern)`);
        return;
    }

    const indexOptions = Object.assign({ background: true }, options || {});
    const indexName = collection.createIndex(key, indexOptions);
    createdIndexCount += 1;
    print(`[CREATE] index ${collectionName}.${indexName}`);
}

function ensureGenericLogIndexes(collectionName) {
    genericLogIndexDefinitions.forEach((definition) => {
        ensureIndex(collectionName, definition.key, {
            name: `${collectionName}_${definition.suffix}`,
        });
    });
}

function ensureExplicitIndexes(collectionName, definitions) {
    definitions.forEach((definition) => {
        ensureIndex(collectionName, definition.key, definition.options);
    });
}

const archiveableLogCollections = [
    'audit_events',
    'security_events',
    'activity_logs',
    'api_request_logs',
    'integration_events',
    'job_events',
];

archiveableLogCollections.forEach((collectionName) => {
    const archiveCollectionName = `${collectionName}_archive`;

    ensureCollection(collectionName);
    ensureCollection(archiveCollectionName);

    if (collectionName === 'api_request_logs') {
        ensureExplicitIndexes(collectionName, apiRequestIndexDefinitions);
        ensureExplicitIndexes(archiveCollectionName, apiRequestIndexDefinitions);
        return;
    }

    ensureGenericLogIndexes(collectionName);
    ensureGenericLogIndexes(archiveCollectionName);
});

// Ditulis oleh IamCacheDiagnosticLogger/IamMongoLogService.
ensureCollection('diagnostic_events');
ensureGenericLogIndexes('diagnostic_events');

// Ditulis oleh alur autentikasi IAM dengan schema/index khusus.
ensureCollection('login_attempts');
ensureExplicitIndexes('login_attempts', loginAttemptIndexDefinitions);

// Tersedia pada config audit sebagai target event notifikasi.
ensureCollection('notification_events');
ensureGenericLogIndexes('notification_events');

// Digunakan oleh service parser dokumen dan sinkronisasi chunk.
ensureCollection('document_parse_jobs');
ensureIndex(
    'document_parse_jobs',
    { document_id: 1, _id: -1 },
    { name: 'document_parse_jobs_document_id_id_index' },
);
ensureIndex(
    'document_parse_jobs',
    { canonical_document_id: 1 },
    { name: 'document_parse_jobs_canonical_document_id_uidx', unique: true, sparse: true },
);
ensureIndex(
    'document_parse_jobs',
    { active_document_id: 1 },
    { name: 'document_parse_jobs_active_document_id_uidx', unique: true, sparse: true },
);

ensureCollection('document_parsed');

ensureCollection('document_chunks');
ensureIndex(
    'document_chunks',
    { document_id: 1, chunk_index: 1 },
    { name: 'document_chunks_document_chunk_uidx', unique: true },
);
ensureIndex(
    'document_chunks',
    { document_id: 1, created_at: 1 },
    { name: 'document_chunks_document_id_created_at_index' },
);
ensureIndex(
    'document_chunks',
    { content: 'text' },
    { name: 'document_chunks_content_text_index', default_language: 'none' },
);

print('');
print(`MongoDB bootstrap selesai untuk database: ${databaseName}`);
print(`Collection dibuat: ${createdCollectionCount}`);
print(`Index dibuat: ${createdIndexCount}`);
print(`Index dilewati: ${skippedIndexCount}`);
print(`Total collection aplikasi: ${targetDb.getCollectionNames().filter((name) => !name.startsWith('system.')).length}`);
