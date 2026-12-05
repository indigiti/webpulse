# 04 — Versioned API and telemetry contract

All first-party management requests go to PHP `/webpulse/api/v1` (base mount configurable). JSON envelope on success: `{"data":...,"meta":{"mode":"LIVE","asOf":"2026-12-05T00:00:00Z"},"requestId":"uuid"}`. On error: `{"error":{"code":"VALIDATION_ERROR","message":"...","fields":{"field":"reason"}},"requestId":"uuid"}`. No stack trace or secret in response.

## Authentication and authorization

`POST /auth/login` -> secure server session; `POST /auth/logout`; `GET /auth/me`. Mutations require session + CSRF header. HTTP-only Secure SameSite session cookie; rotate on login/role change. Scope every read and write by authenticated tenant/project; never trust tenant IDs from the client. Validate Origin and host; CORS disabled for arbitrary origins.

| Method | Endpoint | Purpose |
|---|---|---|
| GET, POST | /projects | list/create project; owner/editor; paginated |
| GET, PATCH | /projects/{id} | read/edit title, timezone, authorized domain; revision required |
| POST | /projects/{id}/verification-challenge | mint expiring DNS/URL proof |
| POST | /projects/{id}/verify | verify via server with SSRF-safe validated resolver |
| GET, POST | /campaigns | list/create draft plan (LIVE target or TEST scoped plan) |
| GET, PATCH | /campaigns/{id} | edit and optimistic revision guard |
| POST | /campaigns/{id}/activate | recheck project proof, permissions and mode constraints |
| POST | /campaigns/{id}/pause | stop future scheduling, cancel in-scope pending work |
| GET | /overview | project, mode, from, to; aggregates + freshness watermark |
| GET | /reports | grouped metrics, mode, project, period |
| GET | /events | redacted/filtered paginated LIVE event list for authorized user |
| GET, POST, PATCH | /schedules, /schedules/{id} | scoped schedule and next-run state |
| GET | /workers, /jobs, /logs, /health | real operational status only |
| POST | /jobs/{id}/cancel | authorized stop with audit record |
| POST | /telemetry/events | separate collector credentials, verified origin and consent gate |
| POST | /internal/worker/results | private scoped service token, job lease and idempotency |
| GET/POST | /api-keys | list labels/create hashed scoped key; reveal plaintext only once |
| POST | /api-keys/{id}/revoke | revoke immediately |

HTTP status: 200/201 success, 202 queued, 400 malformed, 401 unauthenticated, 403 forbidden, 404 absent or undisclosable, 409 revision conflict, 413 payload too large, 422 field validation, 429 limited, 503 dependencies unavailable. Use `Idempotency-Key` for POST creates/activates/worker writes and report duplicate outcome consistently. All timestamps UTC ISO8601; display project timezone in UI.

## Example: create project

~~~json
{
  "title": "Demo publication",
  "canonicalOrigin": "https://demo.example.test",
  "timezone": "Asia/Kolkata",
  "environment": "staging"
}
~~~

Response `data` includes project ID, revision=1, `verificationStatus:"pending"` and no collected events. Domain canonicalization rejects credentials, fragments, non-HTTP(S), noncanonical ports, private/reserved/metadata IPs, redirect escape and rebinding. An arbitrary URL is never enough proof of ownership.

## Campaign semantics

Input fields: `projectId`, `mode` (LIVE or TEST), `sourceGroup` (organic/referral/social/direct/ai-referral), `reportingTopics`, `approvedReferrerDomains`, `providerFocus`, `dailyVisitorGoal`, `bounceRateImprovementGoal`, `targetCountries`, `audienceDeviceFilter`, `averageEngagementSecondsGoal`, `pageDepthGoal`, `approvedEntryPaths`, `schedule`, `state`, `revision`.

- LIVE campaigns contain **goals and analysis rules**; activation never sends fake visitors or alters analytics.
- TEST plans define known staging origins, allowed paths, user agent identified as test, time budget, request budget and kill switch. Must not run into production ad/analytics pixels.
- AI provider focus is a reporting hypothesis, not a controllable source. Attribution needs defensible referrer/campaign evidence and may remain Unknown.
- Source type is exclusive; AI provider checkboxes may be multi-select. Do not assert a device, browser, or referrer that was not actually observed.
- The "bounce rate" UI shows measured rate or a non-executable goal.

## Collector event schema

~~~json
{
  "schemaVersion": 1,
  "eventId": "uuid",
  "projectId": "uuid",
  "type": "page_view",
  "occurredAt": "2026-12-05T10:00:00Z",
  "path": "/admissions/",
  "consentState": "granted",
  "sessionToken": "short-lived-pseudonymous-first-party-token",
  "context": { "deviceClass": "desktop" }
}
~~~

Discard query strings and fragments, cookie values, full IPs and prohibited personal data. Do not accept client-specified geo, browser, visit count, AI source or a privileged override as trusted. Server verifies project + allowed host + consent configuration, dedupes `eventId` and rate-limits. Distinguish ingestion attempt, accepted event and aggregated event. Never ingest automated monitoring into LIVE.

## Private FastAPI service

`GET /health`, `POST /v1/analyze` and `POST /v1/recommend` accept **service-authenticated** redacted limited schemas, return `{"recommendations":[{"text":"...","evidenceIds":["..."],"confidence":"limited"}],"model":"...","generatedAt":"..."}`. Timeout, audit and circuit breaker are configured in PHP. The service does not read or mutate production JSON. It cannot activate campaigns, authorize targets, or increase limits.

## Contract testing

OpenAPI and schema fixtures published with implementation; PHPUnit for PHP validation/authorization, Python pytest for analysis, browser integration for CSRF and expired sessions. Test cross-tenant 404/403, duplicate event/job, stale revision, missing source attribution, race condition, delayed reports and unavailable Python.

### Editor preference extensions
Campaign drafts accept optional growthGoal (integer 0–100), reviewCadence (weekly/monthly/quarterly), targetCities (comma-separated planning labels, max 10), journeyMeasurement and smartReports (boolean, defaults false), reportIpFamily (all/ipv4/ipv6, defaults all). All are planning/reporting preferences, never execution controls. The frontend normalizes same-origin HTTPS entry URLs to relative paths before submission; PHP accepts at most 20 unencoded paths without query strings or fragments. External targets, visitor IP rotation, proxy configuration and raw IP storage are not part of this feature.

### Local planning lifecycle implementation
PATCH projects/{id} supports title and revision only. POST campaigns/{id}/activate and /pause require current revision, owner session and CSRF; activation additionally requires verified domain proof no older than 30 days. Active plans must be paused before editing. GET schedules and GET reports return local planning review schedules/history. The CLI backend/bin/review-tick.php creates bounded review records, never website requests. Measured visitor fields are null until an independently verified collector is introduced.

### Passive source reference and backup endpoints
referrerUrls and socialUrls are separate newline-delimited passive reporting references, maximum 20 each, without credentials, query strings, ports or fragments. They are never requested or sent as referrers. GET /backups lists private snapshot metadata and hash verification status only. POST /backups creates a bounded local snapshot under the existing owner and CSRF gates. Recovery is CLI-only into an empty private directory separate from active storage, and pauses active plans. No live overwrite or public data download is supported.
