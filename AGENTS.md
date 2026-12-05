# WebPulse contributor guardrails

Read README and docs/01–10 plus docs/WEBPULSE-MASTER-BLUEPRINT.md before implementing. Repository documentation is not proof an app exists.

1. PHP is the single application authority for authentication, tenant checks, persistent JSON and jobs. Next.js is static exported; Python/FastAPI is an optional private analysis/approved staging worker.
2. Do not create or advise implementation of traffic fraud, fake AI referrals, inflated analytics, ad clicks, browser impersonation, fingerprint evasion, proxy cycling, or unapproved load. Synthetic checks must be explicitly marked and segregated.
3. Every dashboard metric shows LIVE/TEST/DEMO mode, as-of time and measurement provenance. Never replace API failure with unlabeled fixture values.
4. Verify and persist domain authorization before first-party ingest and tests. Security checks must be enforced server-side even if UI hides controls.
5. Never commit live JSON storage, secrets, passwords, credentials, session files, worker tokens, personal data or production logs.
6. JSON MVP: single writer, exclusive locks, atomic writes, revision checks and verified backups. Service-to-service result ingestion through PHP, not shared file mutation.
7. Before implementing DigiOps pipeline, read its actual parser and CLOUDWAYS-RULESET; test mount path, static export, public/private separation and rollback. Do not apply DigiOps control-plane cloudways bootstrap rules blindly to WebPulse.
8. UI should use original WebPulse brand with accessible dark/light modes. Match screenshot hierarchy and interactions, not proprietary images/trademarks.
9. New endpoints need schemas, RBAC/CSRF tests, and failure/empty/loading behavior. Features must ship with honest status and test evidence.
10. Update docs/09-decisions.md when an architectural choice changes.

11. WebPulse is a standalone application; no WordPress or other CMS plugin, runtime dependency, or CMS-specific integration is in scope. Future external telemetry must use CMS-independent, consent-aware first-party tags or authenticated APIs on verified sites, subject to the existing safety and privacy gates.
