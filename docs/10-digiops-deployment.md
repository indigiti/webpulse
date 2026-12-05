# 10 — DigiOps and Cloudways deployment specification

**Source evidence:** `indigiti/DigiOps/docs/ARCHITECTURE.md` and `docs/CLOUDWAYS-RULESET.md`, plus `indigiti/scrm/.github/workflows/digiops-release.yml` as an artifact naming precedent. Do not assume the screenshot product, WebPulse and DigiOps are already integrated.

## Deployment topology

**Source:** `indigiti/webpulse`, branch `main`. CI checks out exact commit, runs tests, builds Next.js `out/` and bundles PHP entrypoint/private code. GitHub Actions produces an artifact with the name `digiops-release`. DigiOps verifies source commit, run, artifact identity and digest, then stages and publishes to an approved target. No PR-driven production deployment.

**Proposed paths — require DigiOps registration proof:**

~~~text
public_html/webpulse/
  index.html, _next/, ...         # static exported web
  api/index.php                   # same-origin PHP entrypoint/dispatcher
private_html/webpulse/
  app/                            # deployable PHP classes/vendor as approved
  build/                          # deployable metadata/version; optional
  storage/                        # PERSISTENT: never in ZIP / never removed in rollback
  backup/                         # PERSISTENT off-release recovery
~~~

DigiOps control-plane state under `private_html/digiops/` is a separate application and must not be mutated. WebPulse does **not** inherit DigiOps's `cloudways` bootstrap branch workflow; that branch belongs to `indigiti/DigiOps` itself. WebPulse source remains on `main`.

## Artifact structure (proposed, must verify parser)

~~~text
release/
  public/           # built Next.js out/ and PHP public API entrypoint
  private/          # deployable PHP application code only
  RELEASE.json      # schema validated against actual DigiOps release parser
~~~

No credentials, runtime storage, uploaded visitor data, sessions, .env secrets or backups may be packaged. Hidden files are included only when explicitly approved. Do not code a guess at the manifest schema. Confirm exact parser, required keys, root mapping, checksum validation, release name, timestamp and artifact acceptance path first.

## GitHub Actions contract

Trigger validation on PR and main; only main/manual approved workflow generates a deployable artifact. Steps: checkout exact SHA; pinned Node install; frontend typecheck/lint/tests/build; PHP syntax/tests; Python lint/tests if module present; artifact scanner for secrets and banned runtime files; static subpath smoke tests; package; upload `digiops-release` with `include-hidden-files: true` only if needed; record artifact run ID, commit SHA and digest. DigiOps deployment is an explicit separate action, not automatically triggered by artifact upload.

## Cloudways prerequisites

- Confirm app web root and route mapping: `/webpulse/` static HTML and `/webpulse/api/v1` PHP dispatcher. A static export's `basePath` must match the deployed mount at build time.
- Confirm PHP 8.2+ and required extensions, path restrictions, writability and session storage. Never create public storage directories.
- Confirm Cron via Cloudways-approved app mechanism; no assumption of long-running Python/Node process.
- Keep FastAPI worker on a separately approved runtime only if necessary. Service-to-service TLS, authentication and egress ACL.
- Confirm isolated test target; no browser worker test traffic into production ad pixels or normal visit reports.
- Validate data protection and retention rules before collector enablement.

## Release runbook

1. Inspect DigiOps schema and registration; approve WebPulse target and mapping.
2. Freeze schema/backup plan; produce release with exact source SHA; run CI and archive test report.
3. Check artifact digest, path traversal, unexpected files, allowed roots and compatibility.
4. Snapshot current WebPulse executable release and checksum persistent JSON state; do not restore old JSON as part of ordinary code rollback.
5. Stage and publish transactionally through DigiOps; per-app operation lock and request correlation.
6. Probe `/webpulse/`, asset paths, `/api/v1/health`, CSRF/login, canary project read/save, mode visibility and worker state (if enabled).
7. Record deploy success separately from health outcome, in line with DigiOps semantics.
8. If health is unacceptable, roll back executable release only using documented compatibility plan; verify JSON still present and schema readable.
9. Perform recovery drill in staging; include exact installed SHA/artifact/digest in release notes.

## Hard deployment blockers

Missing artifact parser/manifest compatibility; ambiguous public/private mapping; JSON living in deploy path; unavailable rollback; any secret in ZIP; unverified PHP routing; unapproved staging test endpoint; or a non-idempotent migration that cannot be safely reversed.

## Source-level packaging verification
The current DigiOps agent payloads() recognizes a public/ and private/ split; publishRelease() overlays private payload files and switches the public directory. RemoteDeploymentDriver reads RELEASE.json for optional runtimeActivation metadata. DigiOps own tools/package-release.php uses DIGIOPS-BUILD/1, public/private roots and source SHA. WebPulse now has a source-compatible candidate package and local mock layout/health smoke test. Only app/backend deployable source and build metadata enter private/; runtime storage and backups are excluded. The packaged API resolves the default Cloudways sibling private_html path. The Apache rewrite rules and live agent version are not verified in the actual hosting environment. CI emits webpulse-staging-candidate-not-for-deployment, not digiops-release, until target registration, PHP configuration, backup/rollback and live subpath testing are verified. The smoke test is not a real agent deployment or rollback.

## Registered staging application — release promotion
The operator has registered WebPulse in DigiOps with slug webpulse, main branch, artifact digiops-release, health path / and the expected public/private folders. The validation workflow now publishes digiops-release only on main after frontend, PHP and Python jobs pass, using the same run's checksummed candidate. A separate promotion verifies source SHA, run ID, exact file set, manifest consistency and private payload exclusions, marks the manifest staging-only and reruns the mock smoke test. PR builds cannot publish it. This authorizes the staging preview, not production or live collection. PHP environment configuration, persistent Python, Cron, real host health checks and recovery remain separate. The root health route confirms the static preview only; a successful static check does not establish backend readiness. No secrets or runtime state are bundled.

## Staging runtime configuration correction
The registered stage.digiti.in/WebPulse split layout now defaults to a pinned HTTPS origin and private storage. The smoke test runs with all relevant environment values absent and validates anonymous access, origin rejection, private owner provisioning, repeated setup rejection and credential preservation on redeploy. No login bypass or public bootstrap. Owner credentials must be set once by the hosting administrator if not already provisioned.
