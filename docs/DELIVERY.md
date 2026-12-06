# Delivery contract — stay focused

## Work order

Follow the GitHub Project backlog (see `docs/GITHUB_PROJECT.md`) or canonical Issues before Project setup, starting with the highest-priority unblocked item unless fixing a regression/security issue. A vertical slice includes user-visible behavior, admin control, data and tests. Do not spend cycles on repeated governance, backup/recovery orchestration or speculative cloud integrations before a usable launch.

## Feature definition of done

- Public route renders real database content and handles empty/unpublished/expired cases
- Admin can create/edit/publish with Filament where applicable
- Models/migrations/validation/authorization are exercised by tests on PostgreSQL 18
- Responsive, accessible UI with appropriate metadata, links and error states
- Mandatory CI passes for the exact head SHA, PR is merged, changes documented and no unrelated functionality introduced

## Efficiency policy

Use one canonical GitHub Project and native GitHub workflows. Avoid duplicate tracker scripts and repetitive checks. Run fast targeted checks during iteration, then full relevant PostgreSQL/test/build gates before merging. Limit CI to substantive code/config changes, cancel superseded runs and cache package downloads. Inspect real failures before re-running. Do not add schedule-based automation unless a real recurring obligation justifies it. Prefer free, built-in Laravel and Filament functionality over additional hosted services.

## Required CI check and branch protection

`Laravel CI` runs for PRs targeting `main`, pushes to `main`, and manual dispatches. Keep the GitHub Actions check named `app` as the required status check for Main Branch Protection. The `changes` job classifies the effective Git diff: only `docs/**`, root `README.md`, root `AGENTS.md`, `.github/ISSUE_TEMPLATE/**`, and `.github/project-setup-trigger.txt` may skip full runtime CI when no other files changed. Unknown or missing base revisions, manual dispatches, and runtime, dependency, test or workflow changes require full CI. The `runtime` job retains the existing quality, security, build, browser and recovery checks. The final `app` job accepts only successful classification and either successful required runtime CI or an intentionally skipped documentation-only runtime job. Do not restore workflow-level path filters, which can leave required checks pending. A successful documentation-only check does not produce a new native release or revalidate runtime dependencies; retain the last approved runtime artifact. Source freeze and production approval remain separate from repository protection.

## CI performance measurement

Keep all three headless browser engines and existing recovery/security gates on PR and main. Playwright installs only the Chromium headless shell (no full Chromium channel is used by current journeys); Firefox, WebKit and required OS dependencies remain installed. Report separate Compose preparation, browser provisioning, browser acceptance and recovery durations in logs. Do not cache browser binaries or add a browser container until measured download/restore or pull costs justify it. Keep pre-merge native packaging checks, including archive validation, because these catch release regressions before merge. Any later reuse of PR CI results on main must prove exact tested-tree equivalence, trusted workflow provenance and artifact integrity; otherwise run the full gate. Baseline PR #150 runtime: 307 seconds, including 188 seconds in the combined Compose/browser/recovery step (run 47663591158). Compare real runs before claiming savings.

## Codespaces preview update cost

The preview launcher, checker and Codespaces watcher share `scripts/preview-image.sh`: a running image may be reused when all commits since its labeled revision only change documentation, GitHub Actions configuration, tests or host-only preview tooling. The watcher fast-forwards clean `main` and, when the runtime image remains valid, performs a read-only preview health/asset check **without** `docker compose up`, migrations or a rebuild. If that diagnostic fails, it falls back to the normal preview launcher for recovery. Runtime changes continue through the normal rebuild/migration path. Changes to app code, Blade/resources, Dockerfile/Compose, dependencies or other runtime inputs always require a rebuild. Unknown image revisions or diverged histories also force a rebuild instead of silently accepting stale source.

`bash scripts/preview.sh --rebuild` remains the explicit escape hatch for uncommitted runtime edits. The preview checks compare runtime-relevant changes rather than requiring the image label to equal HEAD exactly. A successful preview HTTP check still does **not** constitute browser accessibility acceptance or release approval.

## Mandatory checks

1. `composer validate --strict`
2. `php artisan migrate:fresh --force` against disposable PostgreSQL test database only
3. `php artisan test`
4. `vendor/bin/pint --test` where installed
5. `npm ci && npm run build` if frontend assets change
6. `docker compose config` and container build for infrastructure changes
7. Smoke test relevant public/admin routes before declaring launch-ready

Never run destructive migrations or `migrate:fresh` on a real data database.

## PR policy

One meaningful vertical slice per PR; reduce repeated CI and branches. Commit lock files. A red CI is not a pass. No automatic production deployment or domain cutover. Link the PR to its milestone Issue, record acceptance evidence there, and use GitHub Projects V2 built-in automation for board progress. No custom roadmap generator or manual Markdown status tracker; record only verifiable status and actual GitHub checks. No competing status board in chat or other docs.

## Quality bar

No hardcoded demo data in production UI, no placeholder buttons, no broken links, no dashboard-only feature without public integration when necessary, no needless JS frameworks, no unreviewed open redirects, no student verification workflow.

## Configuration and UI acceptance

For settings/SEO/UI changes, test default and saved values, authorization and invalid input, escaping and media path constraints, public metadata/robots/sitemap consistency, protected route indexing, existing publication and partner-review behavior, and responsive/keyboard regressions. Verify settings survive release changes and backups. Do not claim production acceptance from CI alone. The owner-requested pre-launch configuration and UI gaps recorded in Issue #4 are a bounded exception to the current freeze; re-freeze after implementation, mandatory CI and candidate acceptance. Other speculative features remain deferred.

## Final acceptance and source freeze

Once the MVP requirements are implemented, consolidate verified defects and launch blockers, complete the source audit, and record a candidate revision and CI evidence in Issue #4. Do not open speculative hardening or optional feature PRs merely to extend development. After the candidate is frozen, change source only for verified defects, security, data integrity or launch blockers; revalidate any changed candidate. Keep manual real-device UAT, editorial approval and actual production verification separate. An unavailable environment or tool is an explicit unverified gate, not a pass. Do not rebuild preview after each PR; synchronize at a meaningful acceptance checkpoint. Production deployment, paid services, destructive operations and architecture changes require owner approval.

## Deviation policy

Any new service/package requires evidence of maintenance, compatibility, license and a concrete gap not covered by Laravel/Filament. Update Architecture Decision before adding an extra container. If package is rejected, state why.
