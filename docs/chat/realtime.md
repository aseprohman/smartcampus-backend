# Chat Realtime Contract

Chat REST endpoints provide the initial snapshot and reconnect synchronization.
Reverb events provide incremental updates after that snapshot; clients should not
poll or reload the support queue while the socket is connected.

## Runtime

- HTTP application: `superapps-kampus`
- WebSocket server: `reverb-superapps-kampus`
- Queue workers: `horizon-superapps-kampus`
- Browser WebSocket endpoint: `ws://localhost:8081`
- Broadcast queue: Redis queue `broadcasting`, processed by the Chat Horizon supervisor
- Authenticated channel auth: `POST /broadcasting/auth` with the Passport bearer token
- Public support channel auth: `POST /broadcasting/auth` with `X-Chat-Support-Token`

Start or recreate both backend runtime containers with:

```bash
./podman-run-api.sh
```

The API runner starts `podman-run-reverb.sh` when Chat realtime uses the Reverb
broadcast connection and starts `podman-run-workers.sh` when Redis queues are
enabled. Both supporting containers use `restart=unless-stopped`.

## Channels

| Channel | Subscriber | Authorization |
|---|---|---|
| `private-chat.{conversationId}` | Conversation member or assigned support agent | Passport `api` guard plus active participant check |
| `private-public-support.{sessionId}` | Public support visitor | Valid, unexpired support token |
| `private-chat.support.queue.{workspace}` | Support operator | `chat.support.queue.view` permission |
| `private-chat.support.queue.all` | Support operator viewing all workspaces | `chat.support.queue.view` permission |

Subscribe to either a concrete workspace queue or `all`, not both.

## Support queue events

- `.chat.support.queue.created`: `data.conversation` is a new queue item.
- `.chat.support.queue.updated`: `data.conversation` replaces the matching item by `_id`.

The frontend should apply its active `status` and `workspace` filters after each
upsert. A REST refresh is only required for initial load, explicit reconnect sync,
or recovery from a detected event/sequence gap.

## Conversation events

Conversation and public support channels can receive:

- `.chat.message.created`
- `.chat.message.deleted`
- `.chat.typing.started`
- `.chat.typing.stopped`
- `.chat.read.updated`
- `.chat.support.agent_assigned`
- `.chat.conversation.status_changed`

Every event contains `event_id`, `data`, and `correlation_id`.
