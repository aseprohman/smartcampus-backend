# Chat Module Architecture Baseline

This document records the repository conventions verified before implementing the Chat MVP.

## Existing integration points

- Modules live under `app/Modules/{Module}` and register an infrastructure service provider in `bootstrap/providers.php`.
- HTTP routes are loaded by the module provider. API controllers extend Core `ApiController`, return the standard `ApiResponse` envelope, and resources extend `BaseJsonResource`.
- `RequestIdMiddleware` owns `X-Request-Id`; Chat must preserve that correlation ID in API errors, logs, audit events, queued broadcasts, and integration metadata.
- PostgreSQL remains the source of truth for IAM users, system modules/features, permissions, and Shared file metadata. Chat does not add relational conversation or message tables.
- The configured `mongodb` connection is the repository's existing path to MongoDB. Chat uses native MongoDB collections behind Domain repository contracts, matching existing audit/log infrastructure practice.
- Redis is already configured for cache, queues, locks, and rate limiting. Chat uses the dedicated `chat` Redis/cache connection on `CHAT_REDIS_DB` (DB 0 by default). Its store disables the global Laravel cache prefix because `ChatRedisKeyFactory` owns the complete `superapps:chat:*` namespace.
- IAM permissions are discovered from route `permission:` middleware after `core:module:sync:system-features` creates the module/feature catalog and the IAM route/permission sync commands run.
- IAM audit and security logging are provided by `IamActivityLoggerService`, `IamAuditLoggerService`, and `SecurityEventService`. Secrets, support tokens, and private credentials must never enter their payloads.
- Binary upload remains owned by Shared through `SharedFileUploadService`; Chat stores only authorized attachment references/snapshots and never puts binary data in MongoDB.
- Broadcasting uses Reverb in the verified local runtime. Chat events remain queued and REST-complete when realtime is disabled, while Horizon processes the dedicated `broadcasting` queue when Reverb is enabled.
- Queue workers are managed by Horizon. Chat will use explicit message, realtime, attachment, and maintenance queue names.
- Scheduled commands are registered from `routes/console.php`. Chat maintenance commands must be safe and idempotent.

## Chat boundaries

- Domain: actors, lifecycle enums/value objects, authorization rules, repository and gateway contracts.
- Application: explicit actions/queries for conversations, messages, read cursors, typing, support workflow, attachment workflow, synchronization, and maintenance.
- Infrastructure: five approved MongoDB collections, deterministic index migration, Redis runtime state, Shared/IAM adapters, queued broadcasting, and service provider bindings.
- Presentation: authenticated and public-support controllers, Form Requests, resources, middleware, API routes, and broadcast channel authorization.

## Approved persistence

MongoDB collections are limited to:

1. `chat_conversations`
2. `chat_participants`
3. `chat_messages`
4. `chat_read_cursors`
5. `chat_support_sessions`

Temporary idempotency, typing, presence, rate-limit, sequence/support locks, unread projections, and pending-upload authorization live in Redis. Unread projections are initialized when participants enter a conversation, incremented for every recipient after a message write, reset by read cursors, and recoverable through reconciliation. Shared owns durable file metadata and storage objects.

## Runtime and security invariants

- Private conversations use a canonical participant key, independent of participant order.
- Message writes are idempotent by `(conversation_id, client_message_id)` and use a per-conversation sequence lock plus a unique MongoDB index.
- Every protected operation enforces both IAM permission middleware and conversation-level membership/lifecycle authorization.
- Public support access requires a high-entropy opaque token; only a token hash is stored. The raw token is returned once and never logged.
- Attachment preview/download/delete checks membership or public-session ownership before delegating storage access.
- Important lifecycle and message/attachment mutations emit audit or security events only after the primary write succeeds.
- Reconciliation commands rebuild derived Redis projections from MongoDB; Redis loss cannot corrupt MongoDB source records.

## Verification path

The implementation is verified inside `superapps-kampus` with targeted PHPUnit tests, route inspection, Mongo migration dry-run/status/apply, system-feature and IAM permission/route synchronization, scheduler inspection, and OpenAPI generation.
