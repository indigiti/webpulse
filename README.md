# WebPulse — Website Traffic Intelligence SaaS

**Status:** Product and engineering blueprint only. No running application, analytics collector, traffic delivery engine, or deployed service has been implemented by these documents.

WebPulse is a multi-project website analytics and campaign management dashboard. Its visual direction comes from the five user-provided TrafficPeak dashboard screenshots: a dark purple workspace, slim left navigation, gradient activity strip, metric cards, global audience visualization, recent-visit table, trend chart, project list and three-panel campaign editor.

> **Truth-in-analytics principle:** A recorded visit must come from a genuine, measured, consent-compliant browser event on an authorized website. Planned traffic is a **target**, not guaranteed delivery. Synthetic demo events must never be presented as real traffic or used to inflate third-party analytics, advertising, SEO rankings, or engagement metrics.

## Agreed stack

| Layer | Technology | Responsibility |
| --- | --- | --- |
| Web | Next.js App Router + React + TypeScript | Responsive dashboard |
| Styling | Tailwind CSS + shadcn/ui | UI components and design tokens |
| Integrations | PHP (WordPress plugin / shortcode, optional) | Site ownership verification and tracking snippet installation |
| API | Python + FastAPI + Pydantic | Projects, campaigns, reporting, visitor telemetry |
| MVP persistence | Server-only JSON files | Synthetic seed data and a single-process development proof of concept |
| Production persistence | PostgreSQL (future) | ACID writes, tenants, visits and aggregates |
| Real-time UX | Polling first, then SSE/WebSockets if needed | Freshness without pretending that demo data is live |

The UI can start as a Next.js static export **only if all dynamic operations live behind FastAPI**. Static export does not support Next.js runtime-only server functionality. For server-rendered/authenticated needs, deploy Next.js with its server runtime instead.

## Read the blueprint in order

1. [Product requirements and acceptance](docs/01-product-requirements.md)
2. [Screenshot-based dashboard UI specification](docs/02-dashboard-ui-reference.md)
3. [System architecture and repo layout](docs/03-architecture.md)
4. [REST API and telemetry contract](docs/04-api-contract.md)
5. [JSON model and migration plan](docs/05-json-data-model.md)
6. [Security, consent, and operational constraints](docs/06-security-privacy.md)
7. [Build roadmap, QA, and definition of done](docs/07-roadmap-and-qa.md)
8. [Screenshot-to-feature traceability](docs/08-reference-mapping.md)
9. [Decisions and open questions](docs/09-decisions.md)

Reference fixture: [synthetic demo dataset](examples/demo-data.json).

## MVP boundary

- Working sidebar navigation: Dashboard, Projects, Project Detail.
- Dashboard: page visits, unique visitors, geography panel, recent visits and daily trend with **demo** indicators.
- Projects: create, search, list, open and edit authorized domains.
- Campaign editor: type/source, audience, geography, device mix, journey goals, saved drafts, activation state.
- API: validated project and campaign CRUD; simulated reports generated **only from labeled demo fixtures**.
- Authentication and ownership verification required before collecting events from any website.
- No billing integration, claims of guaranteed traffic, auto-browsing, synthetic clicks, or hidden activity creation in MVP.

## Planned repository structure

~~~text
apps/
  web/                  # Next.js + React + Tailwind + shadcn/ui
  api/                  # FastAPI, Pydantic, JSON store and tests
integrations/
  wordpress/            # Optional PHP install and shortcode
examples/
  demo-data.json        # Synthetic fixture, no personal data
docs/                   # Approved product and engineering specs
~~~

**Next implementation:** scaffold apps/web and apps/api using the phase gates in the roadmap. Do not treat this repository as a running system until those gates pass.

Official references: https://nextjs.org/docs/app/guides/static-exports ; https://fastapi.tiangolo.com/tutorial/cors/ ; https://ui.shadcn.com/docs/installation/next .
