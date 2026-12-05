# 08 — Five screenshot reference-to-feature traceability

**Evidence:** Five TrafficPeak screenshots supplied in the conversation. They are visual references, not code, assets, user authorizations, reliable traffic claims or validated third-party capabilities. The WebPulse implementation must use an original logo, colors tuned for accessibility and original UX wording.

| Ref | Visible screenshot state | WebPulse destination and acceptance |
|---|---|---|
| 1 | Dashboard with narrow left navigation, top bar, purple/cyan activity banner, two KPIs, earth visualization, Recent Page Visits, Traffic Dynamics | `/`; app shell and Overview; date range filters all metrics; valid source/time badge; no fabricated visitor count |
| 2 | Projects listing with Explore your projects, search, Last 7 Days, Create, project title/domain, visits/uniques, source, status, connected and action | `/projects/`; project CRUD/search, date scope, domain verification and server-backed persistence |
| 3 | AI chatbots source selected; six provider checkboxes; Audience sliders, device tiles, country chips; User Journey | `/projects/detail/?id=...`; providerFocus multi-select, read-only attribution framing, usable goal inputs, Save Draft |
| 4 | Organic source selected, Keywords multiline; alternate color/selection state; Audience and Journey | Same editor; sourceGroup=organic, keyword topics input with validation and no ranking guarantee |
| 5 | Referral source selected, Referrer URLs multiline; device, geo and journey controls | Same editor; sourceGroup=referral, approved referrer list for attribution, no spoofed referral generation |

## Layout spec

Desktop shell: near-black violet canvas `#0C071D`, sidebar `#1B1626` (~200px), card `#1D1929`, border `#3D3454`, text `#F8F7FC`, muted `#A8A0BA`, selected violet `#713CF4`, highlights teal `#11B5C6`; compact sidebar rows and dense 12–14px table text, 16–20px headings. Gradient top status strip with a genuine message/last-updated indicator, not a false countdown. Fine 1px borders and 8–12px radii. Dark default, accessible light option. Use a WebPulse mark, not copied brand graphics.

## Screen A — Overview exact zones

- Left 45–50% / Right 50–55% content grid after sidebar on wide desktop; ensure table remains usable at 1280px.
- Left top: Page Views + Unique Visitors stat cards with icons, values, time scope and mode.
- Left bottom: world geographic visualization. For V0.1 use accessible 2D map or original stylized globe **only after data and performance tests**; always include country table fallback. No screenshot globe image borrowed as an asset.
- Right top: recent events table Country / Device / Browser / redacted URL or path / Date; scroll pane with sticky header when necessary.
- Right bottom: Recharts seven-day Traffic Dynamics with actual filters and empty/flat trends allowed.

## Screen B — Projects exact zones

One wide card and control row: heading, search, date picker, Create button. Columns Title, Domain, Page Views, Unique Visitors, Source Classification, Status, Analytics Connection, Created At, Actions. Row selection navigates detail; action icon opens edit. Show skeleton, no projects, verification pending, backend error and demo variants. Example screenshot values 30, 16, imp.news and timestamp are **illustrative** only.

## Screen C — Three-panel editor

**General** (top-left): Title, Domain, exclusive source tiles Organic / Referral / Social / Direct / AI referrals; context-sensitive Keywords / Referrer URLs / AI provider checkbox list. Provider choices shown: ChatGPT, Perplexity, Gemini, Claude, Copilot, Grok. Tooltip must clarify that classification is evidence-based, not a referrer delivery setting.

**Audience** (top-right): Daily unique visitor **goal** (example 2000), Bounce Rate **improvement goal**, Growth Goal/Review Cadence (not automatic traffic delivery), device audience filter, removable India/United States chips and country search. Existing labels such as "Realistic" or "Random" should become measurement-oriented or disabled; no device identity impersonation. No unimplemented pricing/credits.

**User Journey** (full-width bottom): Average engagement time goal (example 120 sec), project-domain validated Entry Point URLs, Pages Per Session goal (example 3), optional Journey measurement and Smart scheduling for reporting/approved checks. Save Draft, Activate/Pause, discard/dirty-state confirmation must exist despite their absence in crop.

## Component checklist

AppSidebar, UtilityBar, ProjectBreadcrumbs, StatusStrip, ModeBadge, PeriodPicker, KPIStatCard, GeoPanel, CountryTableFallback, RecentVisitsTable, TrafficDynamicsChart, ProjectsTable, VerificationBadge, SourceTypePicker, ProviderFocusCheckboxes, CountryChips, DeviceFilter, GoalSlider, ValidatedURLTextarea, SaveBar, Empty/Loading/Error/Stale states.

Interactions require actual state or validated API calls: side navigation, project opening, create modal, selection tiles, typed keywords/URLs, chip removals, responsive drawer, chart tooltips, save feedback after response, date range updates. No dead buttons or deceptive success toasts.

## Acceptance visual checkpoints

Widths 1920/1440/1280/768/390; verify sidebar, gutters, compact table density, 2x2 form grid, text contrast, no clipped side tab; screenshots are reviewed as reference, not pixel-perfect proprietary clone. Label Demo throughout screenshot fixture; never label fixture events "a few seconds ago" as though live. Add a visible time source (sample timestamp or as-of UTC) to table and cards.
