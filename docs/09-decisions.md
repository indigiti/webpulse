# 09 — Architecture decisions, risk register, and pending approvals

## Decisions approved as working blueprint

| ID | Decision | Rationale / constraint |
|---|---|---|
| ADR-001 | PHP 8.2+ is the authoritative backend | Owner explicitly requests PHP; it handles auth, tenancy, CRUD, reports, jobs and JSON writes |
| ADR-002 | Next.js App Router is static-exported in V1 | Compatible with Cloudways static asset hosting; never rely on Node request runtime |
| ADR-003 | FastAPI is optional private AI/analysis service | Python may not run persistently on Cloudways; PHP core degrades gracefully |
| ADR-004 | JSON/JSONL is MVP-only, server-private | Bounded pilot, deterministic storage rules; migration interface required |
| ADR-005 | LIVE, TEST and DEMO are isolated data products | Prevent synthetic events misrepresented as real user behavior |
| ADR-006 | No imitation of genuine visitors, SEO or AI referrals | Legitimate tracking and authorized monitoring rather than fake engagement |
| ADR-007 | UI is inspired by screenshots, original brand assets | Preserve hierarchy, not copied code/logos/claims |
| ADR-008 | DigiOps release uses verified artifact and private state preservation | Matches owner infrastructure conventions; parser contract needs code verification |
| ADR-009 | Fixed static routes + client query IDs | Avoids unsupported arbitrary dynamic routes in Next static export |
| ADR-010 | First implementation uses a 2D map | More accessible, smaller/faster than high-cost 3D globe |
| ADR-011 | Standalone, CMS-independent application | Owner explicitly excludes WordPress integration and CMS plugins; future external collection via generic consent-aware tag or authenticated API only |

## Risks

| Risk | Severity | Mitigation / verification |
|---|---|---|
| PHP/Next path routing on shared Cloudways | High | Proof of subpath routes, client API base, static assets, cookies |
| DigiOps artifact manifest assumptions | High | Inspect actual parser and run staging release preflight |
| Simultaneous JSON writes/tenant scale | High | Single authoritative writer, benchmarks, migration to SQL before scale |
| Monitoring traffic mistaken for engagement | High | Separate mode, test identity, no production analytics, no fake attribution |
| SSRF via URLs / redirects | Critical | Network egress controls and independent validation at each hop |
| Sensitive traffic telemetry | High | Consent, redaction, retention and legal review before LIVE |
| Python runtime not available | Medium | Disabled optional analyzer, separately approved host later |
| Slow or inaccessible globe/chart | Medium | 2D baseline and accessibility fallback |
| Single-host backup failure | High | Hash manifest, tested restore, protected off-host backup plan |

## Blocking verification questions — do not infer answers

1. What is the exact WebPulse DigiOps application registration/target ID and approved public/private folder mapping?
2. What `release/RELEASE.json` manifest schema is accepted by current DigiOps parser and remote agent?
3. Is the Cloudways PHP version 8.2+ with needed extensions, application-level Cron, file-write permissions and path handling verified?
4. Will WebPulse mount at `/webpulse/` on the existing domain or use a dedicated hostname? Test static basePath for the chosen deployment.
5. Is a separate authorized staging domain available for future Playwright checks, and what is its approved test scope/budget?
6. What consent/legal rules, retention schedule and opt-out/deletion workflow govern genuine LIVE visits?
7. Which tenants/users and roles are permitted? Authentication/MFA policy for pilot?
8. When do JSON size/locking/restore metrics mandate SQLite/PostgreSQL migration?
9. What is the actual audience metric definition and bot/test filtering policy? Who approves reporting semantics?

## Reconciliation note

Earlier README and product notes made FastAPI the API and PHP optional; owner-approved technology direction changes that. This documentation set treats PHP as authoritative. Existing `docs/01-product-requirements.md` remains a valid product document, but its high-level API references are governed by `docs/03-architecture.md` and `docs/04-api-contract.md`. The master blueprint is an executive summary; these numbered files give build-level contracts.

**Change control:** any departure from the ADRs must update this log, source design, API schemas and QA gate in a reviewed Git change. No development/release status may be claimed without tests.
