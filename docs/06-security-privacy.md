# 06 — Security, authorization, consent and abuse safeguards

## Nonnegotiable boundaries

- **No manufactured audiences:** WebPulse may measure legitimate visits and run clearly identified, strictly approved staging checks; it may not fabricate ad views/clicks, fake SEO/AI referrals, evade bot detection, spoof browser identities, rotate residential proxies to imitate people, or claim delivery of purchased real visitors.
- **No unapproved load testing:** proof of site control is necessary but not sufficient; explicit staging/test scope and resource budget required. Do not use real production advertising endpoints as load targets.
- **No false metrics:** TEST, LIVE and DEMO separated in ingestion, storage, queries, exports, UX and audit.
- **No secret exposure:** API/session keys, raw tokens, passwords and identifiable logs not in Git, static bundles, public_html or release artifacts.

## Threats and controls

| Risk | Control / test |
|---|---|
| Cross-project / cross-tenant IDOR | Derive tenant scope from authenticated session; check on every object and query; 403/404 non-disclosing test |
| Session theft/CSRF | PHP strict sessions, Secure HttpOnly SameSite, rotation, expiry, CSRF on mutation, origin/host validation |
| Password compromise | PHP `password_hash`/`password_verify`, rate limit login, secure resets, no plaintext storage |
| API abuse | Request-size ceilings, schema validation, rate quotas per identity/project, explicit error/status |
| SSRF / DNS rebinding | Allowlisted scheme/host/port/path; resolve and revalidate each connection/redirect; block private, loopback, link-local, metadata, reserved targets; enforce network egress |
| Browser worker escalation | Isolated sandbox, no shell, fixed approved journeys, block ads and production analytics, no credentials to arbitrary sites, kill switch |
| JSON corruption/races | Locked writer, atomic rename, revision compare, fsync, backup checksum and restore drill |
| Script injection | Escape all collected path text and user inputs, CSP, sanitized links, no unsafe HTML |
| Consent/data minimization | Limit to permitted first-party events, documented basis, cookie consent gating where required, short retention |
| AI prompt injection/exfiltration | Treat website text as data; redact IDs/secrets; restrict output to recommendations; no tool execution from model responses |
| Fraudulent dashboard state | Visible data source, as-of time, empty/stale/error states; no fake "online" or "active visits" |
| Compromised build | Pin dependencies, scan secrets, least-privilege CI, artifact digest verification |

## Ownership and test authorization

Verify domains using expiring DNS TXT record or fixed well-known challenge. Revalidate periodically and at activation. Additional TEST approval records exact environment, scope, target endpoints, rate concurrency, operating window, owner and emergency stop. Invalidate jobs on ownership change or approval expiry. Capture required authorizations in audit logs.

Cron reservations must be idempotent. Per-target rate caps, timeouts, max retries, per-campaign and global stop controls. Elevated 4xx/5xx, latency or CPU signals can automatically lower/stop tests, never raise a cap without human approval.

## Privacy operations

Prior to LIVE launch, document jurisdiction, consent basis, privacy notice, retention periods, deletion/export process, processor/subprocessor inventory, and cross-border transfer analysis. Collect no form field values, sensitive identifiers or query strings. Remove/avoid full IPs. Do not use fingerprinting. Browser UA and country may be lossy and should be labeled as inferred/unknown. Roles: owner/admin, editor/operator, viewer. Audit each create/update/activation/key/recovery operation with actor, object, time, result, and redacted context.

## Production readiness gate

No production collector or worker until penetration/SSRF tests, tenant isolation, privacy review, consent tests, kill switch exercise, backup restore, network isolation, and environment verification pass. Distinguish an approved staging test from marketing traffic every place in the UI and reports.
