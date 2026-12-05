# 01 — Product requirements (PRD)

## Product vision

WebPulse gives a website owner a trustworthy, visually rich workspace for tracking visits, setting campaign goals, comparing acquisition sources and managing several verified domains. The reference screenshots are **visual and interaction references**, not evidence that any service can legitimately create organic traffic, AI recommendations, or a guaranteed bounce rate.

**Audience:** site owner; marketer; agency operator managing authorized client sites; read-only analyst; platform administrator.

**Primary outcome:** users know what actually happened on their sites, can configure measurable campaigns, and can distinguish collected analytics from plans and sample data.

## MVP jobs to be done

- Add a project with title, verified canonical domain, timezone and site label.
- Install WebPulse tracking with explicit notice/consent as required by the deployment context.
- View traffic overview, filter period, inspect geography, device/browser mix, individual redacted page paths, and daily trend.
- Define a campaign with one traffic source grouping, optional sources, audience geography, device preference, daily visit **goal**, journey and schedule **goals**.
- Save as draft, validate configurations, activate or pause monitoring, and see observed versus targeted performance.
- Use a separate clearly labeled sample mode when no real telemetry is available.

## Functional modules

| ID | Module | MVP | Critical behavior |
| --- | --- | --- | --- |
| P01 | App shell | Yes | Collapsible sidebar, project context, profile menu, date range |
| P02 | Dashboard | Yes | Metric summaries, recent visit list, worldwide distribution, trend |
| P03 | Projects | Yes | Search, create/edit, domain verification, status |
| P04 | Campaign editor | Yes | General, Audience, User Journey settings with validation |
| P05 | Sources | Yes | Organic, Referral, Social, Direct, AI referral classification |
| P06 | Analytics ingest | Yes | First-party events from verified domain only |
| P07 | Role access | Yes | Owner, editor, viewer; tenant scoping |
| P08 | Billing/Top Up | Later | Only if a truthful billable product and ledger exist |
| P09 | SEO traffic | Later | Campaign tagging and organic search reporting; never purchased ranking signals |
| P10 | Alerts/export | Later | CSV, webhook, thresholds, scheduled reports |

## Screens and flows

**Flow A — first project:** Sign in → Create project → Validate title/domain → Verify domain by DNS or approved site script → Install tracker → Test verified event → Dashboard. Until verified, project status is Pending and ingest rejects it.

**Flow B — analyze traffic:** Pick project and date range → Display totals computed from visit events → See chart/map/table → Click a row for a limited event detail view → Export later. Table entries must not show personal IP addresses or unredacted query parameters.

**Flow C — create a campaign:** Choose source group → Configure context-specific fields → Set audience/device/geography goals → Set journey and scheduling goals → Review eligibility and policies → Save draft → Activate. Campaign targets do not fabricate users or traffic.

**Flow D — sample demonstration:** User opts into Demo Mode → Visible SIMULATED DATA badge on every analytics card/table/chart → Switch to Live Mode only after verified telemetry exists. Demo events must never enter real reports.

## Campaign editor field policy

- Source type is exclusive: Organic, Referral, Social, Direct or AI referrals.
- AI referrals are measured only where evidence exists (explicit campaign tags and legitimate incoming referrer headers). Some AI apps strip referrers. Never assert the originating LLM without evidence.
- Organic accepts keywords as **reporting topics**; no guarantee of search rankings or organic visits.
- Referral accepts allowed partner URL/domain lists; no referrer spoofing.
- Social accepts known channels/campaign-tagging values.
- Daily unique visitors = target planning value, not an automatic delivery control.
- Bounce rate = observed metric or improvement goal, not a controllable visitor outcome.
- Device selector = analytics filter or desired marketing audience, not browser impersonation.
- Smart scheduling = reminder, reporting, or authorized campaign pacing; no automated imitation of people.
- Automatic journey = optional UX measurement/goal; do not drive real sites with fake page sessions.

## Metric definitions

- Page views: accepted page_view events after bot/test-event filtering, deduped on event ID.
- Sessions: set of events by pseudonymous first-party session key within a configurable inactivity timeout (MVP default 30 minutes).
- Unique visitors: distinct pseudonymous visitor identifiers over chosen reporting period, subject to consent, browser deletion and cross-device undercount. Label estimated when applicable.
- Bounce rate: sessions with exactly one meaningful page view / eligible sessions; document denominator and exclusions.
- Avg time on page: derived only where a defensible engagement/exit signal exists; otherwise display N/A.
- Page depth: average page_view count per eligible session.
- AI referral share: attributable sessions with supported evidence only; unknown remains Unknown.
- Dates: store UTC, display in project timezone, and define date-range inclusivity consistently.

## Non-functional requirements

- Desktop-first fidelity to screenshots plus usable tablet/mobile; keyboard navigable forms.
- Dashboard first meaningful content on a typical connection without an expensive globe blocking interaction.
- Filter and form input changes immediately reflected in local state; Save calls validated API.
- API responses documented with stable JSON schemas and explicit error messages.
- No collection of sensitive form fields or unredacted URL query strings.
- No claim of 'Live' when data is synthetic, delayed or unavailable.

## Excluded from MVP

Real monetary wallet, subscription billing, guaranteed traffic supply, automated visits, ad-view or click generation, ranking manipulation, bot evasion, AI-system referrer spoofing, production multi-tenant scale on JSON, and full enterprise compliance certification.

## MVP acceptance gates

1. Three reference screen families are navigable with correct empty/loading/error states.
2. One can create/edit an authorized project; verification gate is enforced server-side.
3. Campaign draft values survive reload and have field-level validation.
4. Dashboard totals equal the labeled fixture/events for the selected date range.
5. Demo telemetry is isolated from live telemetry.
6. Unauthorized tenant access returns 403/404 without revealing project data.
7. Backend is tested; frontend passes lint/typecheck and keyboard accessibility checks.
