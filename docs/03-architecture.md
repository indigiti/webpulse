# 03 — Application and deployment architecture

## Authority and dependencies

| Component | Must own | Must not own |
|---|---|---|
| Static Next.js/React | UI rendering, visual state, field validation, accessible charts | Credentials, access checks, server sessions, storage |
| PHP 8.2+ REST API | Authentication, role/tenant checks, domain verification, application mutations, reporting, idempotency, file locks, job queue | AI model execution or a long-running browser |
| PHP CLI scheduler | Cron tick, due work selection, nonoverlap lock, limits and cancellation | Unapproved workloads or persistent daemon assumptions |
| Python/FastAPI private adapter | Optional analysis from approved redacted data; authenticated staging browser checks later | User login, canonical JSON writes, independent authorization |
| Private JSON | Single-host source of truth for MVP | Multi-writer distributed production guarantees |
| Collector | Consent-aware first-party events on verified domains | Receiving DEMO/TEST events into LIVE |
| CMS-independent website tag / authenticated ingestion API (planned) | Consent-aware telemetry from verified external sites | Bypassing PHP project authorization; CMS-specific dependencies |

Flow (administrative): browser -> Cloudways static /webpulse/ -> same-origin PHP /webpulse/api/v1 -> domain/service layer -> JSON repositories. PHP -> authenticated FastAPI analysis adapter -> PHP validates/restricts -> UI. If Python is down, CRUD/analytics continue and Insights displays unavailable.

Flow (LIVE): authorized website + consent-qualified first-party snippet -> separate rate-limited collector -> validated/deduped redacted LIVE event store -> aggregate report builder -> dashboard. No script without domain ownership verification.

Flow (TEST): PHP Cron -> scoped durable job -> bounded HTTP check or isolated worker -> idempotent result callback -> TEST report. Worker has egress restrictions, per-domain budget, expiry, cancellation. TEST does not generate LIVE visits or paid ad interactions.

Flow (DEMO): local fixture -> demo-specific endpoint/read-only bundled data -> full UI with DEMO indicator. Never merge fixtures into LIVE or TEST persisted records.

## Routing and module structure

~~~text
frontend/
  app/{page.tsx,projects/page.tsx,projects/detail/page.tsx,
       campaigns/page.tsx,scheduler/page.tsx,workers/page.tsx,
       analytics/page.tsx,ai-insights/page.tsx,logs/page.tsx,settings/page.tsx}
  components/{shell,dashboard,projects,campaigns,charts,ui}
  lib/{api-client,formatters,schemas,mode-provenance}
  types/
backend/
  public/api/index.php
  src/{Http,Auth,Projects,Campaigns,Analytics,Storage,Jobs,Audit}
  bin/{scheduler.php,report-aggregator.php,backup.php}
  tests/
ai-backend/
  app/{main.py,routes,services,schemas}
  tests/
engine/{http,browser,scheduler}/
integrations/tracker/ # planned CMS-independent tag
storage/schema/
examples/
deploy/digiops/
docs/
.github/workflows/
~~~

### Next.js static-export constraints

Set `output: 'export'` and a tested `basePath` for `/webpulse` deployment. Avoid request-time server features (server actions, next auth cookies, proxy/rewrites, dynamic server route generation). Dynamic project IDs are query parameters on a pre-rendered static route, not arbitrarily generated `/projects/[id]`. Never embed secrets in `NEXT_PUBLIC_*` or release JS. Fetch live data via PHP using browser credentials and CSRF protection. Test that deep links and refresh work under the Cloudways mount path.

## Dashboard module contract

1. AppShell: fixed desktop sidebar, mobile drawer, top bar, compact activity strip, explicit mode and stale/read-only status.
2. Overview: period/project filters, two LIVE KPIs, separate TEST KPIs, world distribution/map fallback, redacted visits table, Recharts line/area trend. Change filter -> recompute all related values consistently.
3. Projects: search, creation, verification pending state, status, paginated list, connected analytics indicator, edit.
4. ProjectDetail: General (title/domain/source classification), Audience (targets/device/geography), User Journey (goals and approved entry URLs), Save Draft, Activate/Pause; unsaved-change guard.
5. Campaigns/Schedules: measured outcome vs goal, timezones, next run and authorization scope.
6. Workers/Logs/Insights: real heartbeat, redacted log, evidence-oriented recommendations; never make up availability.

Feature flags: disable billing, purchased traffic, automated audience simulation and production load testing in V1. No paid-credit UI unless a genuine billing contract exists.

## Worker and job states

Campaign `draft -> active <-> paused -> archived`. Job `queued -> leased/running -> succeeded|failed|cancelled|expired`. Distinguish worker online/healthy from "site receives visitors". A terminal result is immutable. Every job has scope, tenantId, expiration, dedupe key, limit, cancellation flag and service identity; scheduler skips expired or unverified domains.

## Failure design

- PHP unavailable: frontend shows failed API/retry; never displays cached as fresh.
- FastAPI unavailable: core remains usable; insight panel unavailable.
- JSON corrupt: fail closed with integrity error; no auto-init or silent overwrite.
- Worker silent/lease expired: mark uncertain/expired, no uncontrolled retry surge.
- Collector delayed: report shows watermark and lag.
- Failed deployment: rollback executable assets, preserve JSON data and audit history.

## Nonfunctional acceptance

Desktop target >=1280px dense, mobile <768px single-column. Support keyboard and reduced motion, WCAG AA contrast checks. API request limits and explicit per-endpoint SLAs are measured, not asserted. Database migration must preserve repositories through interfaces without rewriting controllers. This file governs ownership where README/earlier PRD implied FastAPI was the main API.
