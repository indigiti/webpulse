# Application foundation — review candidate
This change adds a static Next.js workspace, local DEMO project/draft management, fixture-based filters, PHP single-owner pilot authentication, private locked JSON persistence, project creation and DNS verification, campaign planning drafts, and an independent deterministic FastAPI analyzer. It is not a production release.

## Explicit limitations
- The initial backend supports one configured owner, not full multi-tenant user management/RBAC. The JSON state file is bounded to 4 MB. No real analytics collection, scheduled remote jobs, browser automation, worker leases, API-key issuance, backup restore, campaign activation or traffic generation is enabled.
- Operational screens intentionally show empty/unavailable state. Demo browser storage is local; LIVE data is never loaded from fixtures. No map coordinates are invented; country distribution is a labeled table with an ornamental globe icon.
- The private analyzer has tests but is not connected to the PHP application; no Python service or Cloudways configuration is assumed.
- Original visual references were not available. The first UI implements the written violet/light design using a compact shadcn-style Radix Slot/CVA primitive, not the complete shadcn component inventory.
- Dependency ranges are provisional until a reviewed lockfile and audit are obtained. The initial validation workflow is not a release workflow; do not publish a digiops-release until the actual target parser, paths, persistent-state protection and staging smoke/rollback are verified.
- Pilot auth needs HTTPS, an externally configured owner password hash, private storage, app origin and session configuration. No default password. DNS proof is necessary but insufficient to enable execution. No live data permitted until consent and abuse controls are reviewed.
- Browser mode selection currently resets to DEMO on route navigation. Cross-route live mode and full editor behavior need integration QA.
- No claim of successful tests or deployment until CI reports results.

## Local setup
Frontend: cd frontend, npm install, npm run test, npm run typecheck, npm run build. Mount exported files at /webpulse/. PHP: set WEBPULSE_CODE_ROOT, WEBPULSE_STORAGE (absolute private folder), WEBPULSE_APP_ORIGIN (HTTPS origin), WEBPULSE_OWNER_PASSWORD_HASH (password_hash output, provision securely), WEBPULSE_MOUNT. Route /webpulse/api/v1/* to public/api/index.php?route=*. Run php backend/tests/store.php. Python: cd ai-backend, install requirements, python -m pytest. No automatic remote tests.

## Scope clarification (5 December 2026)
WordPress integration and all CMS-specific plugins are excluded by the owner. WebPulse remains a standalone Next.js/PHP application with optional independent Python service. Generic first-party tracking and authenticated ingestion for verified external websites remain planned and disabled pending privacy and security gates. This is a scope correction, not a claim that collection is implemented.

## Reference editor upgrade
The General/Audience/Journey layout now follows the supplied screenshot: source and device selection tiles, provider checkboxes, growth target and cadence, searchable ISO country list with removable chips, manual city labels, same-origin entry URL normalization, journey and report preference toggles, pages-per-session slider, IPv4/IPv6 aggregate reporting preference. Draft values persist via existing PHP JSON storage or local DEMO storage. No new collection, job scheduling, automatic visits, proxy selection, IP rotation or active probes are introduced. Country and city preferences are not measured locations. City names are manual labels, not geocoded search. Project title/domain remain selected/read-only here; project editing and activation/pause remain separate pending features. Browser interaction and persistence QA remain required.

## Local planning lifecycle
Added revision-checked project rename, verified LIVE planning activation/pause, review schedule and history endpoints, and CLI review generation under the same atomic state lock. Verification expires for lifecycle purposes after 30 days; resetting DNS proof pauses active plans. Cadences are fixed 7/30/90-day intervals, not calendar-month recurrence. Missed reviews are collapsed into a single review. No network requests, visitor generation, external report delivery or monitoring jobs are triggered. The scheduler must be configured by the host; until then it is not operational. Reviews store null measured visitors. Mode selection persists within the browser tab and stale responses are guarded during mode changes. Full browser interaction tests remain outstanding.
