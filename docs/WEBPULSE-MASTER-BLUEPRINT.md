# WebPulse — Master engineering blueprint
Status: proposed implementation specification, 2026-12-05. Repository indigiti/webpulse, main. This extends README and docs/01 and 02; where architecture conflicts, this document proposes PHP as the application authority per owner request. Existing truth-in-analytics requirements remain binding.

## 1. Product and boundaries
WebPulse is a self-hosted standalone, CMS-independent multi-project website intelligence and authorized synthetic monitoring platform. Three distinct modes: LIVE (consent-compliant measured readership), TEST (explicitly identified authorized staging checks), DEMO (offline fixtures). Never combine their counters. Campaigns in LIVE are targets, attribution and monitoring plans, not traffic delivery. TEST campaigns are bounded health/performance checks, not artificial readership. No ad impressions/clicks, referrer spoofing, residential proxy rotation, fingerprint evasion or ranking manipulation. No production advertising or production analytics in test browser environments. Separate test analytics properties where needed. No billing in V1.

## 2. Stack and ownership
Next.js App Router static export, React, TypeScript, Tailwind, shadcn/ui, Lucide React, Recharts. PHP 8.2+ owns sessions, RBAC, project/campaign CRUD, JSON writes, authorization, reporting and scheduler. Python/FastAPI is an optional authenticated private service for analysis and authorized browser checks; it never writes shared JSON directly. PHP HTTP checks are not browser sessions. Cron invokes PHP CLI; no runtime Node requirement. Build pinned dependencies in CI. Python runtime availability is a release gate, not presumed Cloudways capability. If unavailable, keep disabled or use isolated approved VPS. JSON is single-host MVP persistence, not a production distributed database.

## 3. Architecture
Browser -> static Next.js assets -> same-origin PHP /api/v1 -> domain services -> JSON repository. PHP scheduler -> durable job records -> bounded HTTP checks or authenticated worker -> PHP result ingestion -> report aggregation. PHP -> FastAPI analysis adapter -> structured recommendations -> PHP validation -> dashboard. AI outage must not impair core functions. AI never authorizes or increases execution limits. Public analytics collector is separate from authenticated administration; consent and ownership gates apply. Worker credentials scoped to assigned tasks; no arbitrary shell.
Proposed tree:
- frontend/app, components/ui, components/dashboard, lib, hooks, types, tests
- backend/public/api/index.php, src/{Auth,Domain,Storage,Http,Reporting,Jobs}, bin, tests
- ai-backend/app/{routes,services,models}, tests, requirements lock
- engine/{http,browser,scheduler}
- storage/schema, examples/demo-data.json (fixtures only; actual state outside git)
- deploy/digiops, tools/package-release.php, .github/workflows/digiops-release.yml
- docs, AGENTS.md, .env.example, .gitignore
Use a fixed static route /projects/detail/?id=... or equivalent client-side selection; do not assume dynamically generated project paths work with static export.

## 4. Dashboard and reference traceability
Reference: docs/02-dashboard-ui-reference.md describes five user-provided TrafficPeak screenshots. Original screenshots not available for direct inspection in repository. Use original WebPulse mark, no copied assets. Dark violet canvas #0C071D, sidebar #1B1626, card #1D1929, border #3D3454, text #F8F7FC, muted #A8A0BA, primary #713CF4, teal #11B5C6; add accessible light theme and contrast-test tokens. Inter or system sans, 14px body, 20px headings, 8–12px radius. Desktop sidebar ~200px, compact utility bar, gradient status strip; mobile Sheet navigation, responsive cards, scrollable tables. Use shadcn Card, Sidebar, Sheet, Button, Dialog, Select, Input, Tabs, Badge, Tooltip, Table, Alert, Skeleton, Slider, Popover. All interactions keyboard accessible, visible focus, reduced motion. WCAG AA target.
| Route | Content and behaviors |
|---|---|
| / | Overview, project/date/mode filters, page views and unique visitors (LIVE/DEMO), test count/success/latency (TEST), 2D map with table fallback, recent redacted visits, Recharts daily trend, system health |
| /projects/ | Search, create, verify, edit, archive, status, analytics connection, metrics, pagination |
| /projects/detail/ | Breadcrumb, General / Audience / Journey editor, dirty-state guard, save draft, activation/pause |
| /campaigns/ | Campaign targets versus measured outcomes; test plans separate; filters and history |
| /scheduler/ | Planned monitoring/report schedules, timezone, next run, pause |
| /workers/ | Heartbeat, capabilities, queue health, offline/degraded states |
| /analytics/ | Trends, sources, country/device/browser, export; no raw IP |
| /ai-insights/ | Evidence, confidence/limitations, recommendations and dismiss |
| /logs/ | Filterable redacted operational and audit events |
| /settings/ | Users, roles, keys, privacy, retention, health, backup |
General editor: title, verified domain, source grouping Organic/Referral/Social/Direct/AI referral; provider names are reporting focus only. Keywords are topics; partner URLs are attribution filters. Audience: daily visitor goal, bounce-rate goal, geography and device filters. Journey: engagement and page depth goals, approved entry URLs. Scheduling means reporting or authorized monitoring, not impersonation. No credits or guaranteed visits. Show empty/loading/error/stale/demo states everywhere. No fabricated online indicators. Date filters must update all dependent views. Initial 2D map; globe optional after usability and licensing review.

## 5. Domain model and JSON
Every entity has UUID, schemaVersion, tenantId where relevant, createdAt/updatedAt UTC, revision. Store display timezone per project. Files outside document root under persistent storage:
- users.json: id, role, passwordHash, status (no plaintext)
- websites.json: id, owner, canonicalOrigin, verification status and timestamps, environment, consent configuration
- campaigns.json: projectId, mode, goals or approved test plan, state, revision
- schedules.json: campaignId, timezone, nextRunAt, enabled
- workers.json: id, capabilities, heartbeat, credential reference (not raw secret)
- config.json: nonsecret defaults, limits, retention
- queue/{jobId}.json: jobId, campaignId, scheduled slot, state, attempts, lease, result reference
- reports/{projectId}/{mode}/{date}.json: aggregates, source watermark
- events/{projectId}/{date}.jsonl: consent-compliant deduplicated redacted events
- logs/{date}.jsonl, audit/{date}.jsonl, backups/
Use stable separate lock files, exclusive read-modify-write locks, temp file same filesystem + flush + atomic rename, schema validation and optimistic revision checks. Lock append-only JSONL writes, rotate and retain with configurable privacy policy; bound input/file sizes. Never auto-reset corrupted data. Backup manifest and checksum, tested restore, single writer per data scope. No live data in git/artifacts. Repository interfaces allow SQLite/PostgreSQL migration; move before multi-host concurrent writers or when measured lock wait, file size, or recovery time exceeds tested SLO. Do not promise scale before benchmarks.

## 6. API contract
Versioned same-origin /api/v1. JSON responses {data,meta,requestId} or {error:{code,message,fields},requestId}; 400 malformed, 401 unauthenticated, 403 forbidden, 404 missing/scoped, 409 stale revision, 422 invalid, 429 limited, 503 unavailable. Paginated lists; stable sort; UTC timestamps; explicit mode and source freshness. CSRF on session mutations, secure HttpOnly SameSite cookies, session rotation; no client secrets.
- POST /auth/login, /auth/logout; GET /auth/me
- GET/POST /projects; GET/PATCH /projects/{id}; POST /projects/{id}/verify
- GET/POST /campaigns; GET/PATCH /campaigns/{id}; POST /campaigns/{id}/activate or /pause
- GET /overview, /reports, /events (projectId,mode,from,to); GET /health
- GET/POST /schedules; PATCH /schedules/{id}
- GET /workers, /jobs, /logs; POST /jobs/{id}/cancel
- POST /telemetry/events: separate collector, strict origin/project binding, consent gate, dedupe eventId, size/rate limits, reject test/demo in LIVE
- POST /internal/worker/results: scoped service authentication, job ownership, idempotency
- FastAPI internal /health, /v1/analyze, /v1/recommend: validated request and response, deadlines, circuit breaker; no public direct access
- API keys: hashed, scoped, expiring, revocable; never show existing secret again.
Publish OpenAPI plus JSON schema examples during implementation. Every endpoint needs tenant authorization tests.

## 7. Execution and scheduling
Project verification via DNS token or fixed well-known challenge; authorization is necessary but not sufficient: TEST requires approved staging targets, explicit scope, resource budget and ad/production telemetry isolation. Reject unapproved redirects, private/link-local/metadata destinations, unsafe schemes and DNS rebinding; enforce egress allowlists independently for browser workers and HTTP clients. No uncontrolled crawling. Tests use declared identity and fixed approved journeys. Start with conservative single-worker health checks; capacity and limits set after staging benchmarks. Cron tick acquires nonoverlap lock, reserves unique schedule slot, validates current scope, queues bounded task; worker lease, timeout, cancellation and terminal result. States draft/active/paused/archived for campaign; queued/running/succeeded/failed/cancelled/expired for jobs. Idempotent result handling, no unlimited retries, stop on authorization loss, overload, elevated errors or emergency stop. No automatic catch-up burst. Timezone display Asia/Kolkata default, UTC schedule storage; test DST. Production monitoring limited to expressly authorized non-ad health endpoints. No load testing on shared news server without separate approval and capacity validation.

## 8. AI modules
Website Analyzer (approved metadata and performance samples), Campaign Planner (goals and reporting schedules), Anomaly Detector (baseline versus measured error/latency), Performance Advisor (evidence-backed suggestions), Failure Analyzer (redacted error summaries), Capacity Predictor (uncertainty and sample size), Intelligent Scheduler (recommend lower/safer test budgets, never overrides ceilings), SEO Analyzer (genuine content and search opportunities), AI Reports (daily/weekly summaries). Start deterministic statistics, optional LLM provider adapter only after privacy/cost review. Never send secrets, identifiers or raw URLs with query parameters to external model. Treat website content as untrusted data; no instruction execution. Record model/version, source range and timestamp; distinguish inference from measurements. Insufficient data -> unavailable, not invented values.

## 9. Security and privacy
Roles owner/admin, editor/operator, viewer; least privilege and explicit tenant scope, ownership checks server-side. PHP password_hash, login throttling, CSRF, session expiry, HTTPS, CSP, output encoding, strict JSON parsing, no arbitrary commands. Service-to-service TLS and scoped rotated credentials. No public storage or logs. Redact query strings, cookies, tokens and IP addresses from reporting. Consent-aware collector, retention/deletion/export policy; review applicable privacy law before enabling LIVE. No device fingerprinting or sensitive field collection. Audit actor/action/target/outcome; append-only, integrity checks; do not log secrets. Separate health status from deployment status. Incident procedure: stop scheduler/workers, revoke keys, preserve redacted evidence, restore verified backups, document recovery.

## 10. DigiOps deployment
Reviewed indigiti/DigiOps README, docs/ARCHITECTURE.md and docs/CLOUDWAYS-RULESET.md; indigiti/scrm .github/workflows/digiops-release.yml provides artifact precedent. Main source branch -> CI approved artifact -> DigiOps registered application -> preflight/verified artifact -> snapshot/staging -> transactional publish -> postdeploy health. Proposed route /webpulse/, public_html/webpulse/, private_html/webpulse/. Package artifact named digiops-release with release/public/, release/private/ and release/RELEASE.json following actual target parser contract (verify exact metadata schema before coding). Public: compiled static assets with correct basePath and API entrypoint. Private deployable code app/ and build/ as appropriate; persistent storage must be excluded from release and rollback. Keep JSON state at private_html/webpulse/storage/ only after confirming managed path preservation; backup before migration and support previous schema. Configure same-origin PHP routing and static directory index; smoke-test deep links, assets, cookies and API under subpath. No production secret in build env or artifacts. Cron installed through approved hosting mechanism, not assumed DigiOps shell access. Python worker service deployed separately only after runtime/preflight verification; keep optional service disabled by default.
CI: checkout exact SHA, pinned dependency install, lint/typecheck/unit tests, static export, PHP lint and tests, Python tests, security and artifact path checks, package and upload with hidden files as needed. No automatic deployment from PR. Record SHA, artifact ID/digest, release ID and health. DigiOps per-project operation lock, verified snapshot, rollback preserving runtime state. DigiOps own cloudways bootstrap branch is not a requirement for WebPulse source repo; do not merge bootstrap branch into main. No live registration or deployment authorized by this documentation task.

## 11. Roadmap and acceptance
| Release | Deliverable | Exit gate |
|---|---|---|
| 0.1 | Scaffold + original dashboard | Three reference screen families navigate, responsive and accessible, fixtures visibly DEMO |
| 0.2 | PHP auth, storage, API | RBAC/CSRF, locking/concurrency/corruption/restore tests pass |
| 0.3 | Projects and campaigns | Verification and tenant isolation, drafts persist, targets distinct from measured data |
| 0.4 | Cron and HTTP monitoring | Scope/rate/cancel/timeout tests, no overlapping or duplicate schedule jobs |
| 0.5 | Analytics and logs | Totals reconcile with fixtures, modes isolated, privacy/redaction verified |
| 0.6 | FastAPI insights | Authenticated calls, schema checks, unavailable fallback, no unsupported conclusions |
| 0.7 | Browser checks | Isolated staging, ads/production analytics disabled, approved navigation and egress enforced |
| 0.8 | Worker management | Offline/lease expiry/retry/cancel tests; no shared multi-host JSON writes |
| 0.9 | DigiOps release | Artifact parser compatibility, subpath smoke test, preservation/rollback rehearsal |
| 1.0 | Approved production build | All previous gates, documented capacity, threat review, restore drill and operator signoff |
QA includes PHP unit/integration, Python pytest, frontend typecheck and component tests, Playwright UI tests against local fixtures, accessibility checks, SSRF and authorization regressions, deployment and rollback tests. No fake success data. Metrics definitions follow docs/01; p50/p95 latency, success rate = successful completed checks / completed checks, cancellation separate; test counts never count as visitors. Release documentation must include known limitations, exact build evidence and unresolved issues.

## 12. Open decisions and blockers
The README and numbered specifications establish PHP as application authority and Python/FastAPI as optional private analysis. Owner scope clarification: WebPulse is standalone and CMS-independent; no WordPress integration or CMS-specific plugin is planned. Future external site collection uses generic consent-aware first-party tags or authenticated APIs only after verification and privacy gates. Actual screenshot files were not inspected, only existing written reference. Verify exact DigiOps app release manifest parser, private-state exclusions, Cloudways PHP extensions/cron, Python process support, worker egress, domain and route, consent requirements, quotas, and backup retention. Public repository must never contain secrets or customer data. No implementation, infrastructure changes or deployment performed by this blueprint.
