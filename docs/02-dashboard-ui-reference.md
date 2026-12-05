# 02 — Dashboard UI reference specification

**Evidence:** Five user-uploaded screenshots of the TrafficPeak interface. This document reconstructs visual hierarchy, labels and component behavior. It does not claim to own the source design/assets. Implement an original WebPulse brand presentation using these layout references.

## Design direction

Visual character: near-black violet canvas, slightly lighter sidebar/card surfaces, thin lavender borders, electric violet selected state, cyan/teal highlights for positive data, pink for audience icon, and a violet-to-cyan gradient banner.

Approximate starting design tokens (tune against screenshots):
- canvas: #0C071D; sidebar: #1B1626; card: #1D1929; field: #251F35.
- text: #F8F7FC; muted: #A8A0BA; border: #3D3454.
- primary: #713CF4; primary-hover: #8558FC; teal: #11B5C6; success: #26C99A.
- radius: 8px for fields, 10–12px cards; 1px borders; no oversized shadows.
- typography: Inter or comparable licensed sans-serif, restrained 12–14px table/body, 16–20px page titles.
- spacing: compact high-density UI at desktop, not oversized marketing tiles.
- desktop sidebar width approx. 190–210px; top utility bar approx. 40px; gradient strip approx. 35px.

Do not duplicate TrafficPeak logo or trademark in WebPulse. Use an original logo and favicon.

## Screen A — Website Traffic / Dashboard

**Chrome:** top-left WebPulse mark; Website Traffic expandable group with Dashboard and Projects; SEO Traffic secondary group with New badge; top bar with account/plan status and controls; narrow campaign/status strip.

**Content:** Dashboard heading with date range control, two KPI cards (Page Visits and Unique Visitors), left panel titled Visitors Worldwide Distribution, right Recent Page Visits table, lower-right Traffic Dynamics chart.

**KPI cards:** each has label, value, colored icon; show data-source state (Demo or Live) and period. Screenshot sample is 30 page visits and 16 unique visitors; these numbers are example values, not live metrics.

**Worldwide panel:** accessible 2D world map or optionally progressive-enhanced 3D globe on a starry dark field. Do not spend first sprint implementing expensive photorealistic globe. Country pins or geographic tint must come from real / demo-labeled aggregate data. Supply a table fallback for accessibility.

**Recent Page Visits table columns:** Country, Device, Browser, URL (redacted/truncated), Date. Paginate or virtualize if needed. Browser and device badges; relative timestamps with tooltip for absolute UTC/project time.

**Traffic Dynamics:** 7 daily buckets in screenshot, teal/violet area/line with visible axes and tooltip; data reflects active filter period. No forced upward trend.

## Screen B — Projects

Breadcrumb/title Projects; large card header Explore your projects; search input; range filter; purple Create button. Table columns: Title, Domain, Page Visits, Unique Visitors, Type, Status, Analytics, Created At, Actions.

Screenshot sample: My first project / imp.news / 30 / 16 / AI chatbots / Active / Connected / 05 Dec 2026. Treat it as a design fixture, **not a verified real project**.

Interactions: query filters title/domain client-side while pagination/state stays predictable; date filter scopes visit metrics not creation unless labeled; Create opens a modal or drawer with title/domain; row opens detail; edit icon opens details; status and analytics each have their own semantics. Include empty state, skeleton and error banner.

## Screen C — Project detail / campaign editor

Breadcrumb Projects > [Project Title] with Active/Pending/Paused status chip.

**General panel (left):**
- Title and verified Domain fields.
- Type tiles: Organic, Referral, Social, Direct, AI chatbots. Single active type, with visible selected border.
- When AI chatbots is selected, show choices: ChatGPT, Perplexity, Gemini, Claude, Copilot, Grok. The user can select more than one provider as classification/analysis focus.
- When Organic selected, show multi-line Keywords field.
- When Referral selected, show multi-line Referrer URLs field.
- Social and Direct each show relevant campaign-tagging help without pretending to control referrers.

**Audience panel (right):**
- Unique visitors per day numeric target, with units and min/max help. Screenshot shows 2000 and an approximate credits number; omit credit pricing until billing exists.
- Bounce rate slider, labeled **improvement goal** rather than manipulable percentage.
- Automatically Increase Traffic by: reframe to **Growth goal / campaign pacing reminder** with cadence.
- Devices: Realistic, Mobile, Desktop, Random in screenshot. In WebPulse, adapt to Audience mix / Report filter with clear semantics; never emulate device fingerprints.
- Geo targeting: removable India and United States chips, searchable countries/cities; empty target means All locations.

**User Journey panel (full width):**
- Average time on page target (e.g., 120 seconds).
- Entry point URLs field, each URL validated as belonging to the verified project domain (or explicitly approved redirect domain).
- Pages per session target slider (screenshot example 3).
- Automatic journey and Smart-Scheduling toggles: **planning/measurement rules**; not fabricated user navigation.
- Bottom sticky Save Draft, Activate/Pause (permission-gated), and Discard Changes actions must be included, though not visible in screenshots.

## Component inventory

AppSidebar, TopUtilityBar, GradientStatusBanner, PeriodPicker, StatCard, GeoVisualization, RecentVisitsTable, TrafficDynamicsChart, ProjectsTable, ProjectStatusBadge, SourceTypeTile, SourceProviderCheckbox, TextAreaChips, MetricTargetInput, GoalSlider, CountryMultiSelect, SettingsSection, SaveBar, DemoDataBadge, EmptyState, ErrorAlert.

Use shadcn/ui primitives: Card, Button, Input, Checkbox, Select, Tabs, Slider, Tooltip, Dialog, Popover, Table, Badge, Skeleton, Alert, Sheet. Use accessible charting and map libraries only after evaluating payload and licensing.

## Interaction contract

- Sidebar groups expand/collapse; navigation is real router state.
- Date selection recomputes all dependent cards, map and chart together.
- Every range/slider displays units, current value, min/max, and accessible text.
- Unsaved edits trigger a confirmation before navigation.
- Save presents pending, success, failed statuses; no unbacked 'Saved' toast.
- Invalid URLs, domains and mutually incompatible values show inline errors.
- Mobile: sidebar becomes a drawer; KPI cards stack; charts remain accessible; tables scroll horizontally or transform into labeled stacked rows.
- Reduced-motion setting turns off decorative transitions; color contrast must pass WCAG AA where applicable.

## Layout targets

- At >= 1280px: sidebar + content grid, dashboard left/right roughly 1:1, editor General/Audience roughly 1:1.
- At 768–1279px: compact sidebar or drawer, panels maintain readability, table scroll.
- Under 768px: single column, sticky action footer, no globe animation by default.
- Use a max content width suited to wide monitoring displays; preserve source screenshot density without making text unreadable.
