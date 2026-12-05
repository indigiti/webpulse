# 05 — JSON MVP storage and migration strategy

This is intentionally **single-host, bounded, single authoritative PHP writer** storage for a proof of concept and limited pilot. It is not a distributed database and must not be sold as one. Python workers send results through PHP rather than editing JSON. Site data and secrets must be **outside Git, release ZIPs, and public_html**.

## Private filesystem

~~~text
private_html/webpulse/storage/
  config.json
  users.json
  websites.json
  campaigns.json
  schedules.json
  workers.json
  sessions/                  # preferably PHP secured session store, not public JSON
  queue/{jobId}.json
  events/{projectId}/{YYYY-MM-DD}.jsonl
  reports/{projectId}/{mode}/{YYYY-MM-DD}.json
  audit/{YYYY-MM-DD}.jsonl
  logs/{YYYY-MM-DD}.jsonl
  backups/{snapshotId}/
  locks/
~~~

| Entity | Required fields | Invariant |
|---|---|---|
| User | id, tenantId, role, passwordHash, status, timestamps, revision | Never plaintext credentials; least privilege |
| Website | id, tenantId, title, canonicalOrigin, timezone, environment, verification/status, consent policy, revision | Can ingest LIVE only while verified |
| Campaign | id, projectId, tenantId, mode, sourceGroup, goals, approvedTestScope (TEST only), state, revision | Goal is not a measurement |
| Schedule | id, tenantId, campaignId, timezone, nextRunAtUTC, enabled, revision | No duplicate slot runs |
| Worker | id, scope, capability, lastHeartbeatUTC, activeLeaseIds, status | No raw secret stored |
| Job | id, tenantId, campaignId, idempotencyKey, dueAtUTC, leaseUntilUTC, attempts, state, resultRef | Monotonic terminal state |
| Event | eventId, projectId, receivedAtUTC, occurredAtUTC, redacted path, pseudonymous key | Immutable, consent-qualified, deduped |
| Report | projectId, mode, dateUTC, pageViews, sessions, visitors, provenance, watermark | Never mixes modes |

Every entity includes `schemaVersion`, UUID, `createdAt`, `updatedAt` and integer `revision`. A report includes `mode` and `asOf`. The selected country, browser or AI source is **observed or explicitly Unknown**, never filled from goal settings.

## Example document

~~~json
{
  "schemaVersion": 1,
  "id": "11111111-1111-4111-8111-111111111111",
  "tenantId": "22222222-2222-4222-8222-222222222222",
  "title": "Sample project",
  "canonicalOrigin": "https://demo.example.test",
  "timezone": "Asia/Kolkata",
  "environment": "staging",
  "verificationStatus": "pending",
  "createdAt": "2026-12-05T00:00:00Z",
  "updatedAt": "2026-12-05T00:00:00Z",
  "revision": 1
}
~~~

## Consistency rules

- Store one schema-validated canonical copy. Use exclusive lock on stable `locks/{entityType}.lock` before read-modify-write; acquire in fixed order to avoid deadlock.
- Reject stale `revision` using 409 Conflict; update revision atomically. All writers use same filesystem and same lock protocol.
- Write to a unique temp path on the **same filesystem**, fsync/flush, atomic rename; protect directories from web reads; enforce permissions and owner.
- For JSONL, validate before append, lock, newline-terminate, bound line size, rotate by date/size. Do not attempt unbounded scans per dashboard request.
- Before write, validate schema, maximum file size, UUID references, tenant relation and compatibility. Never reset corrupt/unknown schema data to empty.
- Keep backup manifest, hashes and retention; test restore to staging. Restore should preserve audit history or record immutable restore event.
- Do not put sessions, secret keys or raw access tokens into downloadable fixture files.
- Counters: derive from deduped events; never accept aggregate counters submitted by browsers as truth.

## Reporting calculation

Page views = accepted unique `page_view` event IDs, excluding known TEST/DEMO/bots. Unique visitors = distinct first-party pseudonymous visitor keys in reporting interval, qualified by consent and retention. Sessions = bounded inactivity window (default 30 min). Bounce rate = eligible sessions with exactly one meaningful page view / eligible sessions (denominator displayed). Time on page may be N/A if no valid exit/engagement evidence. AI sources can be Unknown.

Filter key = tenantId + projectId + mode + from/to in UTC boundaries adjusted from project timezone. Every graph, KPI and table uses the same resolved period and provenance. Cache key must include all these fields.

## Migration thresholds and plan

Move to SQLite (one host) or PostgreSQL (multi-host) **before** worker fleet or concurrent tenant scale. Trigger review on measurable p95 lock wait, increasing dataset size, slow range queries, backup/restore delays or operational SLO failures; do not invent scale figures. Migration: freeze writers -> snapshot/hash -> typed ETL -> verify counts + IDs + tenant scopes -> dual-read comparator (no dual write) -> flip behind repository interface -> rollback data plan. No direct controller filesystem access; use interfaces `ProjectRepository`, `EventRepository`, `JobRepository`.

`examples/demo-data.json` is **not** the schema used for production writes. It is a synthetic UI fixture and must have obvious DEMO provenance.
