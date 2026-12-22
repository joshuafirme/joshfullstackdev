# Private Workspace Connector

Standalone Node.js 22+ connector for Windows. No npm installation or additional packages are required. Run from the repository root. This tool archives approved text and prepares context handoffs; it does not restore native Codex sessions, synchronize source code, or execute remote commands.

## Server preparation

Deploy the updated application image, preserve the current database and APP_KEY, and run:

    php artisan migrate --force
    php artisan config:cache

Sign in to /admin/workspace with the existing administrator account. Public registration remains disabled. Create a Dev Project. Sync starts disabled. Confirm authorization to store the project's information, enter custom redaction terms, and then enable sync. Client work may only be stored with explicit authorization.

Production API requests require HTTPS as detected by Laravel. Keep Caddy as the only public entry point. Configure TRUSTED_PROXIES with the actual proxy address/CIDRs so X-Forwarded-Proto is honored, then recreate the application container. APP_URL=https alone controls generated URLs but does not authenticate a forwarding header. Do not trust arbitrary internet clients or expose Apache directly.

## Compatibility and local visibility

    node resources/workspace-connector/cli.mjs compatibility

Compatibility generates the installed CLI's public JSON schema into the connector's own configuration folder. It does not inspect Codex internal files. Schema generation requests --experimental when supported, then falls back to the stable schema command on older versions. The connector was checked against codex-cli 0.146.1: thread/turns/list and thread/items/list exist on its experimental surface and require capabilities.experimentalApi=true. A stable-only schema omits them, so their absence there does not establish that the installed server cannot paginate.

The read-only connector opts into that capability and uses thread/list metadata plus paginated turns/items before legacy thread/read(includeTurns=true). It does not resume conversations. Cached list metadata can be reused even when a metadata read fails. Older servers or legacy history stores that reject pagination use the documented legacy read. Missing, inaccessible, ephemeral, or empty conversations are reported and excluded; other selected threads can continue to sanitized preview. Error messages identify the method and metadata/history stage and remove known secrets, paths, IDs, quoted payloads, and extra lines.

On 0.146.1, the previous failure was the legacy history fallback: pagination rejected the disabled experimental capability, then thread/read(includeTurns=true) rejected paginated history. Updating the connector fixes this negotiation; it does not require changing saved history.

The CLI and IDE may expose different histories. No shared storage layout is assumed. To explicitly opt into a live read-only visibility check:

    node resources/workspace-connector/cli.mjs compatibility --integration

This requires a typed confirmation and prints thread counts and source types only. To inspect titles and project paths locally, explicitly run list. Nothing is uploaded by compatibility or list. If conversations are missing or the server cannot read saved turns, use a reviewed manual JSON import. No undocumented session files are read or modified. Protocol support is version-sensitive; run compatibility after updating Codex.

If the executable is not on PATH:

    node resources/workspace-connector/cli.mjs configure-binary

Provide the absolute path to your trusted codex.exe. No arbitrary shell command strings are accepted.

## Pairing a device

In Connected Devices, select required endpoint permissions and generate a five-minute single-use pairing code. Then run:

    node resources/workspace-connector/cli.mjs setup

Enter your server origin, device name and pairing code interactively. The pairing code prompt is hidden. Never put pairing codes or tokens in command arguments, source files, logs, tickets, or Git. The server returns a device token once and stores only its SHA-256 hash. Tokens expire after 90 days; rotate and re-pair before expiration. A lost registration response may require a new pairing code because codes cannot be replayed.

The connector stores its token and approved pending uploads using Windows DPAPI CurrentUser under %LOCALAPPDATA%\JoshWorkspaceConnector. Another Windows account or computer cannot decrypt them. Ordinary config.json contains server/device identifiers, local mappings, upload checkpoints, and approval hashes; no conversation bodies or credentials. WORKSPACE_CONNECTOR_HOME may point to another connector-owned folder, for isolated tests or deliberate local configuration. Do not point it at Codex internal storage.

On the server, assign the new device to the relevant projects and enable each device/project grant. Global project permission and the device grant are both required. Then map local paths:

    node resources/workspace-connector/cli.mjs configure

Select an enabled project and enter its local folder. Desktop and laptop paths may differ. Optional safe Git metadata and optional scheduled retry must be enabled separately; both default off. A heartbeat sends only explicitly mapped paths and version metadata. Paths are encrypted on the server.

## Manual synchronization

    node resources/workspace-connector/cli.mjs list
    node resources/workspace-connector/cli.mjs preview
    node resources/workspace-connector/cli.mjs sync

Preview lists only threads whose recorded working directory matches the configured local project path, then requires exact selected thread IDs. It reads user/assistant text only. Tool calls, tool output, reasoning items, attachments and image contents are excluded. It never reads Codex authentication files, environment files, application source, diffs, or private session databases.

The preview filters credentials, assignment-style secrets, JWT-shaped strings, email addresses, long payment-number-shaped strings, phone-shaped values, IP addresses, URLs and custom sensitive terms. Filtering is deliberately conservative and may remove harmless text. It cannot reliably recognize every personal name, customer identifier or confidential business detail. Review the full sanitized preview and confirm that you are authorized to store it. APPROVE saves an immutable encrypted snapshot locally; it does not upload. SYNC confirms uploading that snapshot. A preview without approval transfers nothing.

Only new/changed approved items are uploaded. Source thread/turn/item identifiers and keyed server content hashes support deduplication and updates. Requests have stable UUID idempotency keys. Interrupted requests can be retried with the same approved snapshot; checkpoints advance only after server acknowledgement. A retry with altered content and the same key is rejected. Batches are atomic and bounded to 1 MiB, ten conversations, and 200 items per conversation. The connector uses smaller single-conversation chunks. Archived remote copies are not deleted when local threads disappear.

A deleted conversation leaves a minimal encrypted/hashed source tombstone so stale clients cannot recreate its content. New copies require an explicit reviewed import with a distinct source identifier. Deleting a Dev Project also removes its related workspace records after administrator confirmation; it never deletes the optional public portfolio project.

## Explicit manual import

Use the JSON export from a workspace conversation, or create your own reviewed file outside Codex internal storage. The format is:

    {
      "thread_id": "synthetic-thread-id",
      "title": "Reviewed development notes",
      "created_at": "2026-12-01T10:00:00Z",
      "updated_at": "2026-12-01T10:00:00Z",
      "messages": [
        {
          "turn_id": "turn-1",
          "item_id": "item-1",
          "role": "assistant",
          "content": "A synthetic engineering decision.",
          "position": 0,
          "updated_at": "2026-12-01T10:00:00Z"
        }
      ]
    }

    node resources/workspace-connector/cli.mjs import
    node resources/workspace-connector/cli.mjs sync

Only user and assistant roles are accepted. Manual import passes through the same filtering, preview, approval, and incremental flow. It is not an importer for raw session internals. Keep source identifiers stable when updating your own export.

## Status, disconnection, and scheduling

    node resources/workspace-connector/cli.mjs status
    node resources/workspace-connector/cli.mjs heartbeat
    node resources/workspace-connector/cli.mjs config
    node resources/workspace-connector/cli.mjs disconnect

Disconnect revokes the current token and removes connector-owned credentials and pending snapshots from this Windows user. Other tokens for the device can be revoked from Connected Devices. Rotate credentials there to invalidate old tokens and issue a fresh five-minute code for the same device, preserving project mappings and endpoint permissions.

    node resources/workspace-connector/cli.mjs schedule

Schedule prints a PowerShell Task Scheduler configuration; it does not execute or install a task. Run the printed configuration as the same Windows user who paired the connector. Tasks run every 15 minutes. Each project must explicitly enable scheduled retry in configure. Automatic mode only retries previously approved snapshots; it never silently approves or uploads new or changed conversation content. Preview new content interactively before it can be synchronized. This conservative policy is intentional.

To remove the optional scheduled task, use Windows Task Scheduler and delete JoshWorkspaceApprovedSync. Unregistering the task does not revoke the device token; use disconnect or the admin revocation action as well.

## Handoffs and knowledge

Open a conversation and select Review for handoff, Review as knowledge entry, or Review as task. Nothing is marked complete automatically. Review and edit the draft, then save it. A handoff combines project metadata, manually entered verified notes, explicit Git context, and selected quoted conversation references. Copy the continuation prompt or export Markdown. On the next device, pull authorized Git changes and paste the prompt into a new Codex session. Review the repository before relying on the handoff.

No paid AI API or external summarization service is used. Future AI summarization must be opt-in and show the sanitized outbound data first.

## Storage, retention, backup and recovery

Workspace tables are additive and prefixed workspace_. Conversation bodies, titles, source identifiers, project descriptions, Git metadata, paths, knowledge, task notes, and handoffs use Laravel authenticated encrypted casts. Token and idempotency hashes are not reversible credentials. Search decrypts a bounded authorized candidate set: record lists scan at most 1,000 records; conversations scan up to 500 filtered candidates and 3,000 recent messages. Narrow filters for older data; no plaintext full-text index exists.

Automatic retention is reversible archiving, disabled by default. Explicit administrator deletion remains available with confirmation. If enabled in Workspace Settings, the existing Laravel scheduler can run:

    php artisan workspace:archive-old --dry-run
    php artisan workspace:archive-old

Run Laravel schedule:run from the existing host scheduler if automatic archiving is desired. No new worker or container is required. This release intentionally does not schedule permanent data destruction. Archived/deleted records in old database backups follow your separately managed backup retention policy.

Back up MySQL and preserve APP_KEY securely and separately. Existing private storage volume handling is unchanged. Restore the matching encryption key before reading restored workspace data. Do not replace APP_KEY during deployment. For key rotation, configure Laravel's supported previous keys and plan re-encryption; losing all matching keys makes content unreadable. Device tokens need not be backed up in plaintext: revoke and re-pair devices after a recovery when appropriate. Do not copy DPAPI files between Windows accounts; pair the other device independently.

## Troubleshooting

- 401: expired/revoked token, disabled device, or device owner no longer an administrator. Re-pair or ask the administrator to check device state.
- 403: token permission, project authorization, or device/project grant is missing.
- 409: expired/reused pairing code, changed payload with a reused idempotency UUID, or a deleted source. Generate a new code or preview a fresh upload as appropriate.
- 413: reduce the reviewed payload; server limit is 1 MiB.
- 422: inspect the validated format and timestamps; tool output and unsupported message roles are forbidden.
- 426: Laravel did not detect HTTPS. Correct the trusted proxy CIDRs and forwarded scheme.
- 429: the connector honors Retry-After and retries with the same request identifier.
- Missing threads: verify actual CLI/IDE visibility with the opt-in check. Do not copy or modify undocumented Codex databases. Use manual JSON import.
- DPAPI failure: run under the same Windows user, with Windows PowerShell available. No plaintext credential fallback exists.
- Offline sync: approved encrypted snapshots remain local for retry. New content requires a new approved preview.

## Tests and contract

    node --test resources/workspace-connector/tests/*.test.mjs tests/workspace-form.test.mjs
    php artisan test
    npm run build
    php vendor/bin/pint --dirty --format agent
    php artisan route:list --path=workspace

Tests use synthetic development conversations and a mock App Server. They exercise legacy reads, paginated turns/items, tool exclusion, redaction, JSON imports, incremental batches, HTTPS enforcement, retry behavior, and Windows DPAPI. The actual installed Codex schema is inspected independently; real conversation discovery remains explicitly opt-in.

To explicitly run the read-only integration against at most three threads matching your configured project paths in PowerShell:

    $env:WORKSPACE_CODEX_INTEGRATION='1'
    node --test resources/workspace-connector/tests/live-protocol.test.mjs
    Remove-Item Env:WORKSPACE_CODEX_INTEGRATION

This prints aggregate counts only and never approves, saves, uploads, resumes, or modifies conversation history. Ordinary test runs skip it. The synthetic preview-command test verifies that a failed selection does not prevent another selection reaching preview, and canceling approval saves no snapshot or upload.

openapi.json records the versioned contract. examples/workspace-api.http contains rerunnable requests with placeholder secrets only. The Postman CLI is not installed here; contract and runtime evidence are local OpenAPI, Laravel feature tests, and Node mock/transport tests. No Postman workspace or external mock service is published.

Official protocol reference: https://developers.openai.com/codex/app-server
