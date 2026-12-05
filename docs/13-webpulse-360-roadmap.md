# WebPulse 360 — staged engineering plan
Standalone application; retain DigiOps and private state. Glass UI is a presentation layer, not a substitute for data.
## Stage 1 — reliability and data (M01–M12)
- M01–M04 automatic first-party collection, realtime dashboard, GA4 and Search Console connectors: pending actual source integrations; existing aggregate import available.
- M05–M07 authorized monitoring, regional workers, scheduler: imported network reports and local review CLI exist; hosting, jobs and probes pending.
- M08 validation: bounded imports, signatures, ownership checks implemented for existing inputs; extend to each new connector.
- M09 shared owner/editor/viewer exists; multi-tenant isolation and account administration pending.
- M10 local snapshot/recovery exists; scheduled offsite backup and restore drill pending.
- M11 email/webhook alerts pending; imported network warning flags exist.
- M12 secure CLI owner setup exists; password recovery pending. Host provisioning and live login not independently verified.
## Stage 2 — search and site intelligence (M13–M28)
- M13 first increment: offline HTML snapshot audit; no automatic fetch, crawl, ranking or indexing verification.
- M14–M18 ranking, sitemap/robots, links, indexing, structured data: pending; JSON-LD syntax check only in snapshot audit.
- M19–M20 real-user vitals and device performance pending.
- M21–M22 GEO visibility and citations pending supported evidence sources; referral classification is separate.
- M23–M28 content decay, competitor, internal links, local SEO, accessibility, technology detection pending. Missing image alt attributes are a limited snapshot check, not accessibility certification.
## Stage 3 — advanced intelligence (M29–M45)
- M29 private deterministic aggregate advisor exists; richer evidence-based assistant pending.
- M30–M45 briefings, forecasting, anomaly detection, conversion funnels, attribution, revenue, changes, screenshot regression, white-label/PDF, sharing, uptime status, API/webhooks, agency management, billing and dashboard builder pending.
## Gates
No artificial traffic generation, fabricated search or AI citations, IP rotation, or unverified measurements. Demo remains isolated. Do not open public ingestion or outbound fetches until source authorization, rate limits, privacy, and security controls are tested. All new modules need explicit coverage and provenance. JSON remains a bounded pilot database; plan a migration before high volume or multi-tenant use.

## Evidence increment
Added separate, bounded evidence records for GA4, search performance, p75 vitals, observed GEO, query positions and comparable competitor scores. Owner-only imports, read-only viewers, deduplication, source/scope/period and no live demo fallback. Actual read-only Google reporting CLI adapters for authorized GA4 and URL-prefix Search Console properties; property access, short-lived OAuth tokens and cron remain operator tasks. GA4 hostname-filtered reports and Search Console Pacific-time days are not combined with existing UTC analytics. Daily briefing computes a flat trailing 7-day baseline and 30% change review from 14 consecutive matching days ending yesterday; no missing-day imputation. Google sync conservatively imports days at least three days old, so this particular briefing needs separately supplied current completed-day evidence; automated Google data alone may not qualify. No statistical forecast or alert delivery yet. The other roadmap items remain open.

## Daily review correction and local scheduler
Briefings now accept 14 contiguous completed days ending at the most recent report (no more than seven days old), keeping provenance streams separate; the forecast window is relative to the latest observation, not today. Added owner-triggered daily review generation and private daily-review.php CLI, read-only history, project/date deduplication, recent snapshot failures, traffic threshold flags and recent TEST network warnings. No email/webhook delivery or hosted scheduler activation. Review coverage and truncated finding count are explicit. M30 and M32 have limited local implementations; M11/M39 delivery remains pending.

## Diagnostics and operational increment
M05: private opt-in single-location IPv4 HTTPS HEAD worker, fixed verified origin, no redirects/proxy, globally routable IP validation and pinned address, one check/project/hour, rolling last 1000 observations. Host activation and independent live verification pending. M12: local owner credential rotation via setup-owner.php --rotate, existing session hash version invalidates old sessions; no browser reset route. M15: offline sitemap and robots inventory; no RFC access decision or recursive crawl. M16: operator-attested link HTTP status imports, no live link crawler. M28: HTML technology hints only. M36: normalized main/article/body text hash comparison between saved snapshots; not a full visual or freshness audit. Added Site Diagnostics route with LIVE snapshot and TEST worker history separation. Remaining milestones are not claimed complete.

## Business reporting increment
M33: authorized closed-cohort funnel imports (2–8 monotonic stages), step and completion rates. M34–M35: authorized campaign-level sessions, converting sessions, orders, spend and attributed revenue, per-record ROAS, conversion rate, cost per converting session and average order value. Currency minor units and overlap validation, no cross-currency/scope summation or attribution model. M38: local report display name and print styling, not organization-wide white-label administration. M39: browser print/save PDF and CSV download; scheduled PDF creation/delivery remains pending. Report access follows existing shared workspace roles; no public links, payment processing or multi-tenant claims. Added browser and backend regression tests.
