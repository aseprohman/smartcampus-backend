<?php

use App\Modules\Chat\Domain\Contracts\ParticipantRepository;
use App\Modules\Chat\Domain\Enums\ChatPermission;
use App\Modules\Chat\Infrastructure\Auth\PublicSupportBroadcastUser;
use App\Modules\IAM\Application\Services\PermissionService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat.{conversationId}', function ($user, string $conversationId): bool {
    $actorId = (string) $user->getAuthIdentifier();
    $participants = app(ParticipantRepository::class);

    return $participants->findActive($conversationId, 'user', $actorId) !== null
        || $participants->findActive($conversationId, 'support_agent', $actorId) !== null;
}, ['guards' => ['api']]);

Broadcast::channel('public-support.{sessionId}', function (PublicSupportBroadcastUser $user, string $sessionId): bool {
    return hash_equals($user->sessionId, $sessionId);
}, ['guards' => ['chat-support']]);

Broadcast::channel('chat.support.queue.{workspace}', function ($user, string $workspace): bool {
    $allowedWorkspaces = [...config('chat.support.workspaces', []), 'all'];

    return in_array($workspace, $allowedWorkspaces, true)
        && app(PermissionService::class)->allowsForUser($user, ChatPermission::SupportQueueView->value);
}, ['guards' => ['api']]);

Broadcast::channel('presence-chat.{conversationId}', function ($user, string $conversationId): array|false {
    $actorId = (string) $user->getAuthIdentifier();
    $participant = app(ParticipantRepository::class)->findActive($conversationId, 'user', $actorId)
        ?? app(ParticipantRepository::class)->findActive($conversationId, 'support_agent', $actorId);

    return $participant === null ? false : ['id' => $actorId, 'name' => $participant['display_name_snapshot'] ?? $actorId];
}, ['guards' => ['api']]);

Broadcast::channel('feeder.sync.{runId}', function ($user, string $runId): bool {
    return \Illuminate\Support\Str::isUuid($runId)
        && app(PermissionService::class)->allowsForUser($user, 'feeder.sync.view');
}, ['guards' => ['api']]);
