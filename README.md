# WebPulse — Website Intelligence and Authorized Monitoring

**Status: Blueprint / specification only (5 December 2026). No dashboard application, production collector, scheduler, or worker has been built or deployed.**

WebPulse is a multi-project website analytics, campaign-planning and explicitly authorized test-monitoring SaaS. Its design direction is informed by five TrafficPeak interface screenshots supplied by the product owner. WebPulse uses an original brand and does not reproduce TrafficPeak's trademarks or claim to sell real visitors.

**Truth in analytics:** LIVE = real, consent-compliant first-party measurements; TEST = bounded and identifiable checks against approved targets; DEMO = synthetic local fixtures. These modes have separate data stores and counters. A visit target is not delivered traffic. No simulated event is ever reported as readership, ad engagement, SEO performance or AI referral.

## Agreed V1 stack

| Layer | Technology | Decision |
|---|---|---|
| Frontend | Next.js App Router, React, TypeScript | Static export to Cloudways; all mutations go to PHP |
| Styling and UI | Tailwind CSS, shadcn/ui, Lucide React | Responsive dark/light dashboard |
| Data visualization | Recharts + accessible map/table | Demo/live provenance on every statistic |
| Application API | PHP 8.2+ | **Authoritative** sessions, access control, CRUD, reporting, scheduling |
| AI/analysis | Python 3 + FastAPI | Optional private service, never the owner of application storage |
| Browser test | Playwright + Chromium | Later phase, isolated authorized staging only |
| MVP storage | Private JSON / JSONL | Single-host, single-writer, development and bounded pilot |
| Scheduler | PHP CLI via approved Cron | Durable scoped jobs and emergency stop |
| Site connector | Optional PHP/WordPress plugin | First-party installation and verification |
| CI/CD | GitHub Actions -> DigiOps | Verified release artifact and rollback |
| Hosting | Cloudways + optional approved worker VPS | No persistent Next.js Node runtime |

**Key compatibility:** Next.js `output: 'export'` excludes request-time Next server features (server actions, runtime cookies, server middleware/proxy, dynamic routes without static params). Use static routes, e.g. `/projects/detail/?id=<uuid>`, and same-origin PHP `/api/v1`. Treat Cloudways and DigiOps deployment capabilities as gated by a working proof, not assumptions.

## Product specification — read in this order

1. [Product requirements, metrics, acceptance](docs/01-product-requirements.md)
2. [Dashboard design specification](docs/02-dashboard-ui-reference.md)
3. [Component and system architecture](docs/03-architecture.md)
4. [PHP, collector, and FastAPI API contracts](docs/04-api-contract.md)
5. [Private JSON data model, consistency, migration](docs/05-json-data-model.md)
6. [Security, consent, abuse prevention](docs/06-security-privacy.md)
7. [Release roadmap and test gates](docs/07-roadmap-and-qa.md)
8. [Five screenshot-to-feature mapping](docs/08-reference-mapping.md)
9. [Architectural decisions and blockers](docs/09-decisions.md)
10. [DigiOps and Cloudways release contract](docs/10-digiops-deployment.md)
11. [Master engineering blueprint](docs/WEBPULSE-MASTER-BLUEPRINT.md)

Sample data: [synthetic demo fixture](examples/demo-data.json). Contributor guardrails: [AGENTS.md](AGENTS.md).

## MVP

- Original WebPulse shell, project list, project editor and an analytics overview that genuinely respond to navigation, filters, forms, and visible DEMO data.
- Verified site/project registration, limited RBAC, draft/active/paused campaign plans, dashboard metrics and redacted recent events.
- Explicit mode indicator (LIVE / TEST / DEMO) and source timestamp on every report.
- Persistent project and configuration JSON behind PHP, separate from compiled public assets and Git.
- PHP-operated checks later; Python analysis optional, graceful fallback if unavailable.
- No monetization, misleading real-time indicators, artificial traffic generation, deceptive attribution, or production load testing.

## Suggested code layout (not yet implemented)

~~~text
frontend/                       # Next.js static-export dashboard
backend/public/api/index.php    # PHP same-origin API entrypoint
backend/src/                    # Auth, projects, campaigns, storage, reports, jobs
backend/bin/                    # Approved PHP CLI cron jobs
ai-backend/app/                 # FastAPI private analyzer
engine/http/                    # Bounded authorized health checks
engine/browser/                 # Isolated staging browser checks, later phase
integrations/wordpress/         # Optional site connector
storage/schema/                 # Schemas only; not live customer data
examples/demo-data.json        # Synthetic fixture; not production events
deploy/digiops/                 # Release mapping and smoke-test scripts
docs/                           # Design and product specification
.github/workflows/              # Validation and digiops-release artifact
~~~

## Build evidence and references

The repo currently contains documentation, not implementation. Follow each phase's acceptance gate before claiming it is done. Verify the DigiOps manifest parser/target mapping before writing a release workflow.

- Next.js static export: https://nextjs.org/docs/app/guides/static-exports
- Cloudways private_html: https://support.cloudways.com/en/articles/5123384-securing-app-configuration-files-in-private_html-folder
- DigiOps architecture: https://github.com/indigiti/DigiOps/blob/main/docs/ARCHITECTURE.md
- DigiOps deployment rules: https://github.com/indigiti/DigiOps/blob/main/docs/CLOUDWAYS-RULESET.md
