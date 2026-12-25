<?php

namespace App\Modules\IAM\Application\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Database;
use Throwable;

final class IamMongoLogService
{
    private const INDEX_DEFINITIONS = [
        ['key' => ['event_id' => 1], 'suffix' => 'event_id_index'],
        ['key' => ['correlation_id' => 1], 'suffix' => 'correlation_id_index'],
        ['key' => ['correlation_id' => 1, 'created_at' => 1], 'suffix' => 'correlation_id_created_at_index'],
        ['key' => ['module' => 1], 'suffix' => 'module_index'],
        ['key' => ['actor.id' => 1], 'suffix' => 'actor_id_index'],
        ['key' => ['entity.type' => 1, 'entity.id' => 1], 'suffix' => 'entity_type_entity_id_index'],
        ['key' => ['event_type' => 1], 'suffix' => 'event_type_index'],
        ['key' => ['event_type' => 1, 'status' => 1, 'created_at' => 1], 'suffix' => 'event_type_status_created_at_index'],
        ['key' => ['action' => 1, 'created_at' => 1], 'suffix' => 'action_created_at_index'],
        ['key' => ['status' => 1], 'suffix' => 'status_index'],
        ['key' => ['created_at' => 1], 'suffix' => 'created_at_index'],
    ];

    private const LOGIN_ATTEMPT_INDEX_DEFINITIONS = [
        ['key' => ['event_id' => 1], 'options' => ['name' => 'login_attempts_event_id_unique', 'unique' => true]],
        ['key' => ['correlation_id' => 1], 'options' => ['name' => 'login_attempts_correlation_id_index']],
        ['key' => ['identifier' => 1, 'ts' => -1], 'options' => ['name' => 'login_attempts_identifier_ts_index']],
        ['key' => ['status' => 1, 'ts' => -1], 'options' => ['name' => 'login_attempts_status_ts_index']],
        ['key' => ['user_id' => 1, 'ts' => -1], 'options' => ['name' => 'login_attempts_user_id_ts_index']],
        ['key' => ['client_id' => 1, 'ts' => -1], 'options' => ['name' => 'login_attempts_client_id_ts_index']],
        ['key' => ['name' => 1, 'ts' => -1], 'options' => ['name' => 'login_attempts_name_ts_index']],
    ];

    private const API_REQUEST_INDEX_DEFINITIONS = [
        ['key' => ['correlation_id' => 1], 'options' => ['name' => 'api_requests_correlation_id_unique', 'unique' => true]],
        ['key' => ['route_name' => 1, 'ts' => -1], 'options' => ['name' => 'api_requests_route_name_ts_index']],
        ['key' => ['path' => 1, 'ts' => -1], 'options' => ['name' => 'api_requests_path_ts_index']],
        ['key' => ['status' => 1, 'ts' => -1], 'options' => ['name' => 'api_requests_status_ts_index']],
        ['key' => ['status_code' => 1, 'ts' => -1], 'options' => ['name' => 'api_requests_status_code_ts_index']],
        ['key' => ['method' => 1, 'ts' => -1], 'options' => ['name' => 'api_requests_method_ts_index']],
        ['key' => ['actor_id' => 1, 'ts' => -1], 'options' => ['name' => 'api_requests_actor_id_ts_index']],
    ];

    /**
     * @var array<string, bool>
     */
    private static array $bootstrappedCollections = [];

    public function writeAuditDetail(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.audit_events', 'audit_events'), $payload, 'audit');
    }

    public function writeAuditEvent(array $payload): void
    {
        $this->writeAuditDetail($payload);
    }

    public function writeSecurityEventDetail(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.security_events', 'security_events'), $payload, 'security');
    }

    public function writeSecurityEvent(array $payload): void
    {
        $this->writeSecurityEventDetail($payload);
    }

    public function writeActivityLog(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.activity_logs', 'activity_logs'), $payload, 'activity');
    }

    public function writeApiRequestLog(array $payload): void
    {
        $this->upsertApiRequestDocument((string) config('audit.collections.api_request_logs', 'api_request_logs'), $payload);
    }

    public function writeIntegrationEvent(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.integration_events', 'integration_events'), $payload, 'integration');
    }

    public function writeJobEvent(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.job_events', 'job_events'), $payload, 'job');
    }

    public function writeDiagnosticEvent(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.diagnostic_events', 'diagnostic_events'), $payload, 'diagnostic');
    }

    public function writeNotificationEvent(array $payload): void
    {
        $this->upsertDocument((string) config('audit.collections.notification_events', 'notification_events'), $payload, 'notification');
    }

    public function writeLoginAttempt(array $payload): void
    {
        $this->upsertLoginAttemptDocument((string) config('audit.collections.login_attempts', 'login_attempts'), $payload);
    }

    public function recordJobEvent(
        string $jobName,
        string $status,
        array $metadata = [],
        ?string $correlationId = null
    ): void {
        $this->writeJobEvent([
            'event_id' => (string) Str::uuid(),
            'correlation_id' => $this->normalizeRequiredCorrelationId($correlationId ?? (string) Str::uuid()),
            'event_type' => 'job',
            'action' => $jobName,
            'status' => $status,
            'summary' => Str::headline(str_replace(['.', '_', '-', '\\'], ' ', $jobName)),
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    public function recordStandardJobEvent(
        string $action,
        string $status,
        string $jobName,
        array $metadata = [],
        ?string $correlationId = null,
        ?int $durationMs = null,
    ): void {
        $enrichedMetadata = array_filter([
            'job_name' => $jobName,
            'duration_ms' => $durationMs,
            ...$metadata,
        ], static fn (mixed $value): bool => $value !== null);

        $this->writeJobEvent([
            'event_id' => (string) Str::uuid(),
            'correlation_id' => $this->normalizeRequiredCorrelationId($correlationId ?? (string) Str::uuid()),
            'event_type' => 'job',
            'action' => $action,
            'status' => $status,
            'summary' => Str::headline(str_replace(['.', '_', '-'], ' ', $action)),
            'metadata' => $enrichedMetadata,
            'created_at' => now(),
        ]);
    }

    public function recordStandardIntegrationEvent(
        string $action,
        string $status,
        ?string $providerCode = null,
        array $metadata = [],
        ?string $correlationId = null,
    ): void {
        $enrichedMetadata = array_filter([
            'provider' => [
                'name' => $providerCode,
            ],
            ...$metadata,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);

        $this->writeIntegrationEvent([
            'event_id' => (string) Str::uuid(),
            'correlation_id' => $this->normalizeRequiredCorrelationId($correlationId ?? (string) Str::uuid()),
            'event_type' => 'integration',
            'action' => $action,
            'status' => $status,
            'summary' => Str::headline(str_replace(['.', '_', '-'], ' ', $action)),
            'metadata' => $enrichedMetadata,
            'created_at' => now(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function logCollections(bool $withArchive = false): array
    {
        $collections = $this->baseLogCollections();

        if (! $withArchive) {
            return $collections;
        }

        $archiveCollections = array_map(
            static fn (string $collection): string => $collection.'_archive',
            $collections
        );

        return array_values(array_unique([...$collections, ...$archiveCollections]));
    }

    /**
     * @return array<int, array{
     *     collection: string,
     *     archive: bool,
     *     indexes: array<int, array{name: string, status: string}>,
     *     status: string
     * }>
     */
    public function initializeCollections(bool $withArchive = true, bool $dryRun = false): array
    {
        $database = $this->database();
        $existingCollections = $this->existingCollectionNames($database);
        $report = [];

        foreach ($this->logCollections($withArchive) as $collection) {
            $archive = str_ends_with($collection, '_archive');
            $collectionExists = in_array($collection, $existingCollections, true);
            $existedBeforeInitialization = $collectionExists;

            if (! $collectionExists && ! $dryRun) {
                $database->createCollection($collection);
                $existingCollections[] = $collection;
                $collectionExists = true;
            }

            $indexes = $this->initializeCollectionIndexes($collection, $dryRun);
            $collectionStatus = $dryRun
                ? ($existedBeforeInitialization ? 'skipped' : 'planned')
                : ($existedBeforeInitialization ? 'skipped' : 'ensured');
            $status = $this->mergeInitializationStatus($collectionStatus, $indexes);

            $report[] = [
                'collection' => $collection,
                'archive' => $archive,
                'indexes' => $indexes,
                'status' => $status,
            ];
        }

        return $report;
    }

    /**
     * @return array<string, int>
     */
    public function archiveOldDocuments(int $retentionDays = 90, int $batchSize = 500): array
    {
        $archived = [];
        $before = now()->subDays(max($retentionDays, 1));

        foreach ($this->archiveableCollections() as $collection) {
            $archiveCollection = $collection.'_archive';
            $this->ensureIndexes($collection);
            $this->ensureIndexes($archiveCollection);
            $timestampField = $this->archiveTimestampField($collection);

            $documents = $this->collection($collection)
                ->find(
                    [$timestampField => ['$lt' => $this->toMongoDate($before)]],
                    ['limit' => max($batchSize, 1)]
                )
                ->toArray();

            $count = 0;

            foreach ($documents as $document) {
                $normalized = json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($normalized)) {
                    continue;
                }

                $eventId = trim((string) ($normalized['event_id'] ?? ''));
                $eventKey = trim((string) ($normalized['event_key'] ?? ''));
                $filter = $eventId !== ''
                    ? ['event_id' => $eventId]
                    : ['event_key' => $eventKey !== '' ? $eventKey : hash('sha256', json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))];

                $normalized['archived_at'] = $this->toMongoDate(now());

                $this->collection($archiveCollection)->updateOne(
                    $filter,
                    ['$set' => $normalized],
                    ['upsert' => true]
                );

                if (isset($document->_id)) {
                    $this->collection($collection)->deleteOne(['_id' => $document->_id]);
                    $count++;
                }
            }

            $archived[$collection] = $count;
        }

        return $archived;
    }

    public function ensureIndexes(?string $collection = null): void
    {
        if ($collection !== null) {
            $this->ensureCollectionIndexes($collection);

            return;
        }

        foreach ($this->archiveableCollections() as $name) {
            $this->ensureCollectionIndexes($name);
        }
    }

    public function upsertDocument(string $collection, array $payload, string $eventType = 'document'): void
    {
        $sanitized = $this->sanitize($payload);
        $eventId = trim((string) ($sanitized['event_id'] ?? ''));
        $correlationId = $this->normalizeRequiredCorrelationId($sanitized['correlation_id'] ?? null);
        $sanitized['correlation_id'] = $correlationId;

        if ($eventId === '') {
            throw new InvalidArgumentException('Document must include `event_id`.');
        }

        try {
            $this->ensureCollectionIndexes($collection);

            $document = $this->normalizeDocument($sanitized, $eventType, $eventId);

            $this->collection($collection)->updateOne(
                ['event_id' => $eventId],
                ['$setOnInsert' => $document],
                ['upsert' => true]
            );
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }

    public function upsertLoginAttemptDocument(string $collection, array $payload): void
    {
        $sanitized = $this->sanitize($payload);
        $eventId = trim((string) ($sanitized['event_id'] ?? ''));
        $correlationId = $this->normalizeRequiredCorrelationId($sanitized['correlation_id'] ?? null);

        if ($eventId === '') {
            throw new InvalidArgumentException('Document must include `event_id`.');
        }

        try {
            $this->ensureLoginAttemptIndexes($collection);

            $document = $this->normalizeLoginAttemptDocument($sanitized, $eventId, $correlationId);

            $this->collection($collection)->updateOne(
                ['_id' => $eventId],
                ['$set' => $document],
                ['upsert' => true]
            );
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }

    public function upsertApiRequestDocument(string $collection, array $payload): void
    {
        $sanitized = $this->sanitize($payload);
        $correlationId = $this->normalizeRequiredCorrelationId($sanitized['correlation_id'] ?? null);

        try {
            $this->ensureApiRequestIndexes($collection);

            $document = $this->normalizeApiRequestDocument($sanitized, $correlationId);

            $this->collection($collection)->updateOne(
                ['_id' => $correlationId],
                ['$set' => $document],
                ['upsert' => true]
            );
        } catch (Throwable $throwable) {
            report($throwable);
        }
    }

    private function ensureCollectionIndexes(string $collection): void
    {
        $this->initializeCollectionIndexes($collection, false);
    }

    private function ensureLoginAttemptIndexes(string $collection): void
    {
        if ((self::$bootstrappedCollections['login_attempt:'.$collection] ?? false) === true) {
            return;
        }

        $existingNames = [];
        $existingKeySignatures = [];

        foreach ($this->collection($collection)->listIndexes() as $index) {
            if (method_exists($index, 'getName')) {
                $existingNames[] = (string) $index->getName();
            }

            if (method_exists($index, 'getKey')) {
                /** @var mixed $key */
                $key = $index->getKey();
                $existingKeySignatures[] = $this->indexKeySignature($key);
            }
        }

        foreach (self::LOGIN_ATTEMPT_INDEX_DEFINITIONS as $definition) {
            $name = (string) ($definition['options']['name'] ?? '');
            $signature = $this->indexKeySignature($definition['key']);
            $exists = ($name !== '' && in_array($name, $existingNames, true))
                || ($signature !== '' && in_array($signature, $existingKeySignatures, true));

            if ($exists) {
                continue;
            }

            $options = array_merge(['background' => true], $definition['options']);
            $this->collection($collection)->createIndex($definition['key'], $options);
        }

        self::$bootstrappedCollections['login_attempt:'.$collection] = true;
    }

    private function ensureApiRequestIndexes(string $collection): void
    {
        if ((self::$bootstrappedCollections['api_request:'.$collection] ?? false) === true) {
            return;
        }

        $existingNames = [];
        $existingKeySignatures = [];

        foreach ($this->collection($collection)->listIndexes() as $index) {
            if (method_exists($index, 'getName')) {
                $existingNames[] = (string) $index->getName();
            }

            if (method_exists($index, 'getKey')) {
                /** @var mixed $key */
                $key = $index->getKey();
                $existingKeySignatures[] = $this->indexKeySignature($key);
            }
        }

        foreach (self::API_REQUEST_INDEX_DEFINITIONS as $definition) {
            $name = (string) ($definition['options']['name'] ?? '');
            $signature = $this->indexKeySignature($definition['key']);
            $exists = ($name !== '' && in_array($name, $existingNames, true))
                || ($signature !== '' && in_array($signature, $existingKeySignatures, true));

            if ($exists) {
                continue;
            }

            $options = array_merge(['background' => true], $definition['options']);
            $this->collection($collection)->createIndex($definition['key'], $options);
        }

        self::$bootstrappedCollections['api_request:'.$collection] = true;
    }

    private function indexKeySignature(mixed $key): string
    {
        if ($key instanceof \Traversable) {
            $key = iterator_to_array($key);
        }

        if (! is_array($key)) {
            return '';
        }

        return json_encode($key, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
    }

    private function database(): object
    {
        /** @var mixed $connection */
        $connection = DB::connection((string) config('audit.detail_connection', 'mongodb'));

        if (is_object($connection)) {
            try {
                /** @var mixed $database */
                $database = $connection->getDatabase();

                if ($database instanceof Database || is_object($database)) {
                    return $database;
                }
            } catch (Throwable) {
            }
        }

        throw new \RuntimeException('MongoDB database access is not available on the configured audit connection.');
    }

    private function collection(string $name)
    {
        try {
            /** @var Collection $collection */
            $collection = $this->database()->selectCollection($name);

            return $collection;
        } catch (Throwable) {
        }

        /** @var mixed $connection */
        $connection = DB::connection((string) config('audit.detail_connection', 'mongodb'));

        if (is_object($connection)) {
            try {
                /** @var Collection $collection */
                $collection = $connection->getCollection($name);

                return $collection;
            } catch (Throwable) {
            }
        }

        throw new \RuntimeException('MongoDB collection access is not available on the configured audit connection.');
    }

    /**
     * @return array<int, string>
     */
    private function archiveableCollections(): array
    {
        return $this->baseLogCollections();
    }

    /**
     * @return array<int, string>
     */
    private function baseLogCollections(): array
    {
        return [
            (string) config('audit.collections.audit_events', 'audit_events'),
            (string) config('audit.collections.security_events', 'security_events'),
            (string) config('audit.collections.activity_logs', 'activity_logs'),
            (string) config('audit.collections.api_request_logs', 'api_request_logs'),
            (string) config('audit.collections.integration_events', 'integration_events'),
            (string) config('audit.collections.job_events', 'job_events'),
        ];
    }

    /**
     * @return array<int, array{name: string, status: string}>
     */
    private function initializeCollectionIndexes(string $collection, bool $dryRun): array
    {
        if ($this->isApiRequestCollection($collection)) {
            return $this->initializeExplicitIndexes($collection, self::API_REQUEST_INDEX_DEFINITIONS, $dryRun);
        }

        $existingNames = [];
        $existingKeySignatures = [];

        foreach ($this->collection($collection)->listIndexes() as $index) {
            if (method_exists($index, 'getName')) {
                $existingNames[] = (string) $index->getName();
            }

            if (method_exists($index, 'getKey')) {
                /** @var mixed $key */
                $key = $index->getKey();
                $existingKeySignatures[] = $this->indexKeySignature($key);
            }
        }

        $report = [];

        foreach (self::INDEX_DEFINITIONS as $definition) {
            $name = $collection.'_'.$definition['suffix'];
            $signature = $this->indexKeySignature($definition['key']);
            $exists = in_array($name, $existingNames, true) || in_array($signature, $existingKeySignatures, true);
            $status = $exists ? 'skipped' : ($dryRun ? 'planned' : 'ensured');

            if (! $exists && ! $dryRun) {
                $this->collection($collection)->createIndex(
                    $definition['key'],
                    ['background' => true, 'name' => $name]
                );
            }

            $report[] = [
                'name' => $name,
                'status' => $status,
            ];
        }

        if (! $dryRun) {
            self::$bootstrappedCollections[$collection] = true;
        }

        return $report;
    }

    /**
     * @param  array<int, array{key: array<string,int>, options: array<string,mixed>}>  $definitions
     * @return array<int, array{name: string, status: string}>
     */
    private function initializeExplicitIndexes(string $collection, array $definitions, bool $dryRun): array
    {
        $existingNames = [];
        $existingKeySignatures = [];

        foreach ($this->collection($collection)->listIndexes() as $index) {
            if (method_exists($index, 'getName')) {
                $existingNames[] = (string) $index->getName();
            }

            if (method_exists($index, 'getKey')) {
                /** @var mixed $key */
                $key = $index->getKey();
                $existingKeySignatures[] = $this->indexKeySignature($key);
            }
        }

        $report = [];

        foreach ($definitions as $definition) {
            $name = (string) ($definition['options']['name'] ?? json_encode($definition['key'], JSON_UNESCAPED_SLASHES));
            $signature = $this->indexKeySignature($definition['key']);
            $exists = ($name !== '' && in_array($name, $existingNames, true))
                || ($signature !== '' && in_array($signature, $existingKeySignatures, true));
            $status = $exists ? 'skipped' : ($dryRun ? 'planned' : 'ensured');

            if (! $exists && ! $dryRun) {
                $this->collection($collection)->createIndex(
                    $definition['key'],
                    array_merge(['background' => true], $definition['options'])
                );
            }

            $report[] = [
                'name' => $name,
                'status' => $status,
            ];
        }

        if (! $dryRun) {
            self::$bootstrappedCollections['api_request:'.$collection] = true;
        }

        return $report;
    }

    /**
     * @return array<int, string>
     */
    private function existingCollectionNames(object $database): array
    {
        $collections = [];

        foreach ($database->listCollections() as $collectionInfo) {
            if (method_exists($collectionInfo, 'getName')) {
                $collections[] = (string) $collectionInfo->getName();
            }
        }

        return $collections;
    }

    /**
     * @param  array<int, array{name: string, status: string}>  $indexes
     */
    private function mergeInitializationStatus(string $collectionStatus, array $indexes): string
    {
        $statuses = array_column($indexes, 'status');
        $statuses[] = $collectionStatus;

        if (in_array('ensured', $statuses, true)) {
            return 'ensured';
        }

        if (in_array('planned', $statuses, true)) {
            return 'planned';
        }

        return 'skipped';
    }

    private function normalizeDocument(array $payload, string $eventType, string $eventKey): array
    {
        $createdAt = $this->toMongoDate($payload['created_at'] ?? $payload['occurred_at'] ?? now());
        $updatedAt = $this->toMongoDate($payload['updated_at'] ?? now());
        $occurredAt = $this->toMongoDate($payload['occurred_at'] ?? $payload['created_at'] ?? now());

        $actorId = Arr::pull($payload, 'actor_id') ?? Arr::get($payload, 'actor.id');
        $actorType = Arr::pull($payload, 'actor_type') ?? Arr::get($payload, 'actor.type');
        $entityId = Arr::pull($payload, 'entity_id') ?? Arr::get($payload, 'entity.id');
        $entityType = Arr::pull($payload, 'entity_type') ?? Arr::get($payload, 'entity.type');
        $ipAddress = Arr::pull($payload, 'ip_address');
        $userAgent = Arr::pull($payload, 'user_agent');
        $eventId = $this->normalizeNullableString($payload['event_id'] ?? null);
        $correlationId = $this->normalizeNullableString($payload['correlation_id'] ?? null);
        $normalizedEventType = $this->normalizeNullableString($payload['event_type'] ?? $eventType) ?? $eventType;
        $action = $this->normalizeNullableString($payload['action'] ?? null);
        $status = $this->normalizeNullableString($payload['status'] ?? 'success') ?? 'success';
        $metadata = $this->normalizeValue($payload['metadata'] ?? []);
        $module = $this->normalizeNullableString(Arr::pull($payload, 'module') ?? Arr::get($metadata, 'module')) ?? 'IAM';
        $source = $this->sourceNode($correlationId, $ipAddress, $userAgent, $metadata);
        $genericActor = $this->actorNode($actorId, $actorType, $metadata);
        $genericEntity = $this->entityNode($entityId, $entityType, $eventId ?? $eventKey, $normalizedEventType, $metadata);

        $document = [
            'event_id' => $eventId,
            'event_key' => $eventKey,
            'correlation_id' => $correlationId,
            'module' => $module,
            'event_type' => $normalizedEventType,
            'action' => $action,
            'status' => $status,
            'summary' => $this->normalizeNullableString($payload['summary'] ?? null),
            'message' => $this->normalizeNullableString($payload['message'] ?? null),
            'metadata' => $metadata,
            'before' => $this->normalizeValue($payload['before'] ?? null),
            'after' => $this->normalizeValue($payload['after'] ?? null),
            'payload' => $this->normalizeValue($payload['payload'] ?? null),
            'timestamp' => $occurredAt,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'occurred_at' => $occurredAt,
        ];

        if ($eventType === 'audit') {
            $document['actor'] = $this->filteredNode([
                'id' => $this->normalizeNullableString($actorId) ?? 'anonymous',
                'type' => $this->normalizeNullableString($actorType) ?? ($actorId !== null ? 'user' : 'system'),
                'display_name' => $this->normalizeNullableString(Arr::get($metadata, 'actor_display_name')),
            ]);
            $document['entity'] = $this->filteredNode([
                'id' => $this->normalizeNullableString($entityId) ?? $eventId ?? $eventKey,
                'type' => $this->normalizeNullableString($entityType) ?? ($normalizedEventType !== '' ? $normalizedEventType : 'audit_event'),
            ]);
            $document['source'] = $source;
            $document['reason'] = $this->normalizeNullableString(Arr::get($metadata, 'reason'));
            $document['sensitivity'] = $this->normalizeNullableString(Arr::get($metadata, 'sensitivity'));
        }

        if ($eventType === 'security') {
            $document['severity'] = $this->securitySeverity($status);
            $document['actor'] = $this->filteredNode([
                'id' => $this->normalizeNullableString($actorId),
                'type' => $this->normalizeNullableString($actorType) ?? ($actorId !== null ? 'user' : null),
                'email' => $this->normalizeNullableString(Arr::get($metadata, 'email')),
            ]);
            $document['authentication'] = $this->filteredNode([
                'guard' => $this->normalizeNullableString(Arr::get($metadata, 'guard')),
                'session_id' => $this->normalizeNullableString(Arr::get($metadata, 'session_id')),
                'client_id' => $this->normalizeNullableString(Arr::get($metadata, 'client_id')),
            ]);
            $document['source'] = $source;
            $document['risk'] = $this->filteredNode([
                'reason' => $this->normalizeNullableString(Arr::get($metadata, 'reason')),
            ]);
        }

        if ($eventType === 'activity') {
            $document['actor'] = $genericActor;
            $document['entity'] = $genericEntity;
            $document['source'] = $source;
        }

        if ($eventType === 'api_request') {
            $document['actor'] = $genericActor;
            $document['source'] = $source;
            $document['request'] = $this->requestNode($payload, $metadata);
            $document['response'] = $this->responseNode($payload, $metadata, $status);
        }

        if ($eventType === 'integration') {
            $document['actor'] = $genericActor;
            $document['entity'] = $genericEntity;
            $document['source'] = $source;
            $document['provider'] = $this->providerNode($metadata);
            $document['direction'] = $this->normalizeNullableString(Arr::get($metadata, 'direction'));
            $document['request'] = $this->requestNode($payload, $metadata);
            $document['response'] = $this->responseNode($payload, $metadata, $status);
            $document['related_entity'] = $this->relatedEntityNode($metadata);
        }

        if ($eventType === 'job') {
            $document['entity'] = $genericEntity;
            $document['job'] = $this->filteredNode([
                'name' => $this->normalizeNullableString(Arr::get($metadata, 'job.name') ?? Arr::get($metadata, 'job_name') ?? $action),
                'class' => $this->normalizeNullableString(Arr::get($metadata, 'job.class')),
            ]);
            $document['queue'] = $this->filteredNode([
                'name' => $this->normalizeNullableString(Arr::get($metadata, 'queue.name') ?? Arr::get($metadata, 'queue')),
                'connection' => $this->normalizeNullableString(Arr::get($metadata, 'queue.connection') ?? Arr::get($metadata, 'connection')),
            ]);
            $document['attempt'] = $this->normalizeInt(Arr::get($metadata, 'attempt') ?? Arr::get($metadata, 'attempts'));
            $document['related_entity'] = $this->relatedEntityNode($metadata);
        }

        return Arr::whereNotNull($document);
    }

    private function normalizeLoginAttemptDocument(array $payload, string $eventId, string $correlationId): array
    {
        $metadata = is_array($payload['metadata'] ?? null) ? $payload['metadata'] : [];
        $ts = $this->toMongoDate($payload['attempted_at'] ?? $payload['occurred_at'] ?? $payload['created_at'] ?? now());
        $name = $this->normalizeNullableString($payload['action'] ?? null)
            ?? $this->normalizeNullableString($payload['event_type'] ?? null)
            ?? 'login';
        $reason = $this->normalizeNullableString($payload['message'] ?? null)
            ?? $this->normalizeNullableString(Arr::get($metadata, 'reason'))
            ?? 'unknown';

        $document = [
            '_id' => $eventId,
            'event_id' => $eventId,
            'correlation_id' => $correlationId,
            'ts' => $ts,
            'name' => $name,
            'status' => $this->normalizeNullableString($payload['status'] ?? 'failed') ?? 'failed',
            'reason' => $reason,
            'identifier' => $this->normalizeNullableString($payload['identifier'] ?? null),
            'identifier_type' => $this->normalizeNullableString($payload['identifier_type'] ?? null),
            'user_id' => $this->normalizeLoginAttemptUserId($payload['actor'] ?? null),
            'guard' => $this->normalizeNullableString(Arr::get($metadata, 'guard')),
            'remember_me' => (bool) (Arr::get($metadata, 'remember_me', false)),
            'client_id' => $this->normalizeNullableString(Arr::get($metadata, 'client_id')),
            'session_id' => $this->normalizeScalar(Arr::get($metadata, 'session_id')),
            'mfa_required' => $this->normalizeBooleanOrNull(Arr::get($metadata, 'mfa_required')),
            'ip' => $this->normalizeNullableString(Arr::get($payload, 'source.ip_address')),
            'user_agent' => $this->normalizeNullableString(Arr::get($payload, 'source.user_agent')),
            'expires_at' => $this->normalizeNullableString(Arr::get($metadata, 'expires_at')),
            'locked_until_at' => $this->normalizeNullableString(Arr::get($metadata, 'locked_until_at')),
        ];

        return Arr::whereNotNull($document);
    }

    private function normalizeApiRequestDocument(array $payload, string $correlationId): array
    {
        $path = $this->normalizeNullableString($payload['path'] ?? null);
        $routeName = $this->normalizeNullableString($payload['route_name'] ?? null);
        $module = Str::contains(Str::lower((string) $path), ['/api/eoffice/', 'api/eoffice/', '/api/public/eoffice/', 'api/public/eoffice/'])
            || Str::startsWith(Str::lower((string) $routeName), ['eoffice.', 'api.eoffice.'])
                ? 'eoffice'
                : 'IAM';
        $timestamp = $this->toMongoDate($payload['ts'] ?? $payload['occurred_at'] ?? $payload['created_at'] ?? now());
        $actorId = $this->normalizeScalar($payload['actor_id'] ?? null);

        $document = [
            '_id' => $correlationId,
            'event_id' => $module === 'eoffice' ? $correlationId : null,
            'correlation_id' => $correlationId,
            'module' => $module,
            'event' => 'api_request',
            'timestamp' => $timestamp,
            'ts' => $timestamp,
            'route_name' => $routeName,
            'path' => $path,
            'method' => $this->normalizeNullableString($payload['method'] ?? null),
            'status' => $this->normalizeNullableString($payload['status'] ?? 'success') ?? 'success',
            'status_code' => $this->normalizeInt($payload['status_code'] ?? null),
            'duration_ms' => $this->normalizeInt($payload['duration_ms'] ?? null),
            'request_size' => $this->normalizeNullableString($payload['request_size'] ?? null),
            'response_size' => $this->normalizeNullableString($payload['response_size'] ?? null),
            'actor_id' => $actorId,
            'actor_type' => $this->normalizeNullableString($payload['actor_type'] ?? null),
            'actor' => $this->filteredNode([
                'id' => $actorId,
                'type' => $this->normalizeNullableString($payload['actor_type'] ?? null) ?? ($actorId !== null ? 'user' : 'anonymous'),
            ]),
            'entity' => $this->filteredNode([
                'id' => $routeName ?? $path ?? $correlationId,
                'type' => 'api_route',
            ]),
            'ip' => $this->normalizeNullableString($payload['ip'] ?? $payload['ip_address'] ?? null),
            'user_agent' => $this->normalizeNullableString($payload['user_agent'] ?? null),
        ];

        return Arr::whereNotNull($document);
    }

    private function securitySeverity(string $status): string
    {
        return match ($status) {
            'failed', 'blocked', 'revoked', 'expired' => 'warning',
            default => 'info',
        };
    }

    private function sanitize(mixed $payload): mixed
    {
        if (is_array($payload)) {
            $maskedFields = array_map('strtolower', (array) config('audit.masking', []));
            $result = [];

            foreach ($payload as $key => $value) {
                $normalizedKey = strtolower((string) $key);

                if (
                    in_array($normalizedKey, $maskedFields, true)
                    || Str::contains($normalizedKey, [
                        'password',
                        'token',
                        'secret',
                        'otp',
                        'credential',
                        'authorization',
                        'authorization_code',
                        'provider_code',
                        'private_key',
                        'id_token',
                    ])
                ) {
                    $result[$key] = '[redacted]';

                    continue;
                }

                $result[$key] = $this->sanitize($value);
            }

            return $result;
        }

        return $payload;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalizeValue($item);
            }

            return $normalized;
        }

        if ($value instanceof UTCDateTime) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $this->toMongoDate($value);
        }

        if (is_object($value)) {
            return $this->normalizeValue((array) $value);
        }

        return $value;
    }

    private function actorNode(mixed $actorId, mixed $actorType, array $metadata): ?array
    {
        return $this->filteredNode([
            'id' => $this->normalizeNullableString($actorId) ?? $this->normalizeNullableString(Arr::get($metadata, 'actor.id')),
            'type' => $this->normalizeNullableString($actorType)
                ?? $this->normalizeNullableString(Arr::get($metadata, 'actor.type'))
                ?? ($actorId !== null ? 'user' : null),
            'display_name' => $this->normalizeNullableString(Arr::get($metadata, 'actor.display_name') ?? Arr::get($metadata, 'actor_display_name')),
        ]);
    }

    private function entityNode(mixed $entityId, mixed $entityType, ?string $fallbackId, string $fallbackType, array $metadata): ?array
    {
        return $this->filteredNode([
            'id' => $this->normalizeNullableString($entityId)
                ?? $this->normalizeNullableString(Arr::get($metadata, 'entity.id'))
                ?? $fallbackId,
            'type' => $this->normalizeNullableString($entityType)
                ?? $this->normalizeNullableString(Arr::get($metadata, 'entity.type'))
                ?? ($fallbackType !== '' ? $fallbackType : null),
        ]);
    }

    private function sourceNode(?string $correlationId, mixed $ipAddress, mixed $userAgent, array $metadata): ?array
    {
        return $this->filteredNode([
            'ip_address' => $this->normalizeNullableString($ipAddress) ?? $this->normalizeNullableString(Arr::get($metadata, 'source.ip_address')),
            'user_agent' => $this->normalizeNullableString($userAgent) ?? $this->normalizeNullableString(Arr::get($metadata, 'source.user_agent')),
            'correlation_id' => $correlationId,
            'method' => $this->normalizeNullableString(Arr::get($metadata, 'source.method') ?? Arr::get($metadata, 'request.method')),
            'route' => $this->normalizeNullableString(Arr::get($metadata, 'source.route') ?? Arr::get($metadata, 'request.route')),
        ]);
    }

    private function requestNode(array $payload, array $metadata): ?array
    {
        return $this->filteredNode([
            'method' => $this->normalizeNullableString(Arr::get($metadata, 'request.method') ?? $payload['request_method'] ?? null),
            'path' => $this->normalizeNullableString(Arr::get($metadata, 'request.path') ?? $payload['request_path'] ?? null),
            'route' => $this->normalizeNullableString(Arr::get($metadata, 'request.route') ?? $payload['request_route'] ?? null),
            'query' => $this->normalizeValue(Arr::get($metadata, 'request.query')),
            'headers' => $this->normalizeValue(Arr::get($metadata, 'request.headers')),
            'body' => $this->normalizeValue(Arr::get($metadata, 'request.body')),
        ]);
    }

    private function responseNode(array $payload, array $metadata, string $defaultStatus): ?array
    {
        return $this->filteredNode([
            'status_code' => $this->normalizeInt(Arr::get($metadata, 'response.status_code') ?? $payload['response_status_code'] ?? null),
            'duration_ms' => $this->normalizeInt(Arr::get($metadata, 'response.duration_ms') ?? $payload['duration_ms'] ?? null),
            'status' => $this->normalizeNullableString(Arr::get($metadata, 'response.status') ?? $defaultStatus),
            'headers' => $this->normalizeValue(Arr::get($metadata, 'response.headers')),
            'body' => $this->normalizeValue(Arr::get($metadata, 'response.body')),
        ]);
    }

    private function providerNode(array $metadata): ?array
    {
        return $this->filteredNode([
            'name' => $this->normalizeNullableString(Arr::get($metadata, 'provider.name') ?? Arr::get($metadata, 'provider')),
            'type' => $this->normalizeNullableString(Arr::get($metadata, 'provider.type')),
            'tenant' => $this->normalizeNullableString(Arr::get($metadata, 'provider.tenant')),
        ]);
    }

    private function relatedEntityNode(array $metadata): ?array
    {
        return $this->filteredNode([
            'id' => $this->normalizeNullableString(Arr::get($metadata, 'related_entity.id')),
            'type' => $this->normalizeNullableString(Arr::get($metadata, 'related_entity.type')),
            'name' => $this->normalizeNullableString(Arr::get($metadata, 'related_entity.name')),
        ]);
    }

    private function filteredNode(array $node): ?array
    {
        $filtered = Arr::whereNotNull($node);

        return $filtered === [] ? null : $filtered;
    }

    private function normalizeInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        return null;
    }

    private function normalizeBooleanOrNull(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
    }

    private function normalizeScalar(mixed $value): string|int|float|bool|null
    {
        if (is_string($value)) {
            $normalized = trim($value);

            return $normalized === '' ? null : $normalized;
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        return null;
    }

    private function toMongoDate(mixed $value): ?UTCDateTime
    {
        if ($value instanceof UTCDateTime) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return new UTCDateTime($value);
        }

        if (is_numeric($value)) {
            return new UTCDateTime(((int) $value) * 1000);
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return new UTCDateTime(now()->parse($value));
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    private function normalizeRequiredCorrelationId(mixed $value): string
    {
        $correlationId = $this->normalizeNullableString($value);

        if ($correlationId === null) {
            throw new InvalidArgumentException('correlation_id is required for IAM MongoDB detail writes.');
        }

        return $correlationId;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function archiveTimestampField(string $collection): string
    {
        return $this->isApiRequestCollection($collection) ? 'ts' : 'created_at';
    }

    private function isApiRequestCollection(string $collection): bool
    {
        $primary = (string) config('audit.collections.api_request_logs', 'api_request_logs');

        return $collection === $primary || $collection === $primary.'_archive';
    }

    private function normalizeLoginAttemptUserId(mixed $value): string|int|null
    {
        if (is_array($value) || is_object($value)) {
            /** @var mixed $actorId */
            $actorId = Arr::get((array) $value, 'id');

            return $this->normalizeScalar($actorId);
        }

        return $this->normalizeScalar($value);
    }
}
