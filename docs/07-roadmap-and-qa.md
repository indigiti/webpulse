# 07 — Delivery roadmap, quality gates and definition of done

This roadmap expresses acceptance conditions, not completion claims. The repository initially contains documentation only.

| Phase | Deliverables | Exit criteria |
|---|---|---|
| 0.1 UI | Next.js export, original logo, dashboard + projects + detail screens, shadcn components, demo fixtures | Screenshot hierarchy, route navigation, real controls, responsive checks, clearly DEMO; lint, types and keyboard tests |
| 0.2 PHP core | auth, CSRF, users/tenant RBAC, JSON repository and locks, sessions | Cross-tenant access denied; optimistic revision and corrupt-data tests; password and cookie tests |
| 0.3 Projects | create/list/detail, verification challenge, edit, sources and audience planning | Domain verification enforced; drafts survive reload; unsafe URL rejected |
| 0.4 Authorized monitoring | PHP Cron, durable queue, bounded HTTP health checks on approved endpoints | scope/rate/timeout/cancel/dedupe/stop tests; no overlapping ticks |
| 0.5 Analytics | consent-aware LIVE events, separate TEST results, reports, chart and logs | event dedupe, provenance isolation, date filtering and totals reconciliation |
| 0.6 Insights | optional FastAPI analysis, deterministic baselines, insight provenance | offline fallback, bounded payloads, authenticated private calls; no unsupported AI claims |
| 0.7 Browser checks | isolated Playwright staging worker with network restrictions | approved origin only; clear test identity; ads/analytics disabled; kill-switch verified |
| 0.8 Operations | workers, heartbeat, leases, retry ceilings, alerts and backups | expiry/cancel/restore scenarios; replay protection; no distributed JSON writers |
| 0.9 DigiOps | exact artifact layout, GitHub Actions validation, staging release, rollback | verified manifest parser; safe private-state preservation; project subpath and API smoke checks |
| 1.0 pilot | documented capacity and operator runbooks | threat/consent review, p95 SLO measurements, staging restore, authorized signoff |

## Test matrix by layer

- Frontend: component behavior, form validation, number formatter, filters synchronized across KPI/map/table/chart, mobile drawer, aria labels, reduced motion, dark/light contrast, no missing asset paths.
- PHP: PHPUnit tests for auth, IDOR/RBAC, CSRF, schema, path traversal, data locks and revisions, empty/invalid JSON, transaction commit/rollback.
- Python: pytest for allowed analysis schema, redaction, private auth, untrusted content, unavailable provider, exception/timeout behavior.
- HTTP/scheduler: stop/timeout/approval lost, duplicate slot, symlink/redirect/DNS rebinding block, overload circuit-break.
- Integration: install tracker only on verified domain with consent gating; reconcile 30 demo page views to demo fixture; never convert demo to live.
- Release: exact source SHA and artifact digest; nonpublic file checks; deployment smoke (GET static assets, login, API health, project save, reload, rollback); retained JSON checksums.

## Pixel/interaction review of screenshots

Three reference families and five screenshot states: Overview, Projects, and Project Editor with Organic, Referral and AI chatbot source-specific fields. At desktop >=1280px sidebar ~200px, top utility 40px, gradient strip ~35px, General and Audience approximately half width, full-width User Journey beneath. At <=767px navigation is a Sheet, panels stack, tables scroll/transform, action controls remain reachable. No TrafficPeak wordmark. Refer to docs/02 and docs/08.

## Operational acceptance

- Status is truthful: DEMO/TEST/LIVE, worker heartbeat, report watermark and availability must be displayed.
- Existing Live analytics can never silently fall back to DEMO counts.
- JSON cannot be lost or reset during release, rollback or schema migration; restoration rehearsal documented.
- No scope bypass; test egress default denied.
- Each task is tracked in Git with issue/PR evidence, tests and linked acceptance criteria.
- Do not mark version 1.0 complete from presence of documents or a screenshot. Record build SHA, artifact digest, deployed version and the actual test result.

## DigiOps specific release checklist

Read docs/10. Confirm valid release metadata shape with DigiOps implementation (not assumed). Package public compiled frontend and PHP entrypoint; private PHP code only under deployable path; exclude storage, credentials and sessions. Use approved pipeline and exact commit. Verify Cloudways `/webpulse/` path, PHP version/extensions, Cron availability, Python worker runtime and persistence. Stage, back up, deploy, smoke test and rehearse rollback before production approval.
