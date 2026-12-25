<?php

namespace App\Core\Workflow\Domain\Contracts;

interface WorkflowRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function publishedVersion(string $templateCode): ?array;

    /** @return array<string, mixed> */
    public function graph(int $versionId): array;

    /** @param array<string, mixed> $attributes */
    public function createInstance(array $attributes): string;

    public function lockInstance(string $instanceId): ?object;

    public function instanceIdByIdempotency(string $idempotencyKey): ?string;

    /** @return array<string, mixed>|null */
    public function instanceDetail(string $instanceId): ?array;

    /** @param array<string, mixed> $attributes */
    public function updateInstance(string $instanceId, array $attributes): void;

    /** @param array<string, mixed> $attributes */
    public function createNodeInstance(array $attributes): string;

    /** @param array<string, mixed> $attributes */
    public function updateNodeInstance(string $nodeInstanceId, array $attributes): void;

    public function lockNodeInstance(string $nodeInstanceId): ?object;

    public function nodeInstance(string $nodeInstanceId): ?object;

    /** @param list<array<string, mixed>> $assignments */
    public function createAssignments(array $assignments): void;

    public function lockAssignment(string $assignmentId, int $actorUserId): ?object;

    /** @param array<string, mixed> $attributes */
    public function updateAssignment(string $assignmentId, array $attributes): void;

    public function cancelPendingAssignments(string $nodeInstanceId, ?string $exceptAssignmentId = null): void;

    /** @return list<object> */
    public function nodeAssignments(string $nodeInstanceId): array;

    /** @return list<object> */
    public function activeNodeInstances(string $instanceId): array;

    public function cancelActiveNodes(string $instanceId, ?string $exceptNodeInstanceId = null): void;

    public function nextAttempt(string $instanceId, string $nodeId): int;

    public function hasActiveApprovalNode(string $instanceId): bool;

    /** @return list<object> */
    public function transitionsFrom(string $nodeId, string $outcome): array;

    /** @param array<string, mixed> $attributes */
    public function recordTransition(array $attributes): bool;

    public function arrivalCount(string $instanceId, string $nodeId): int;

    public function incomingCount(string $nodeId): int;

    /** @param array<string, mixed> $payload */
    public function recordEvent(string $instanceId, string $eventType, ?int $actorUserId, ?string $nodeInstanceId, array $payload = [], ?string $idempotencyKey = null, ?string $correlationId = null): void;

    public function eventExists(string $instanceId, string $idempotencyKey): bool;

    /** @return array<string, mixed> */
    public function inbox(int $actorUserId, int $page = 1, int $perPage = 20): array;
}
