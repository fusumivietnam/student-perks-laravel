# Administrator and maintenance handover

Student Access Hub is a public directory; external providers handle verification, payment and redemption. The owner assigned content entry, review and expansion to the administrator in [#159](https://github.com/fusumivietnam/student-perks-laravel/issues/159#issuecomment-8140038363). This guide describes existing functionality, not a new feature or a separate roadmap.

## Content operations

- Sign in at /admin using the intended administrator account over HTTPS. Do not share credentials or grant administrator access to untrusted users.
- Manage Brands and Categories before Offers. Keep public slugs stable; use the existing publication controls. An offer must satisfy its publication dates and published parent records to appear publicly.
- Review the official HTTPS destination, regional eligibility, price, license and renewal terms before publication. Use the existing partner review action after human review. Unreviewed, changed or stale links are not eligible for clickable public CTAs; see PRODUCT.md.
- Manage Articles and Pages using the existing plain-text fields. Use Preview saved after saving. Confirm desktop/mobile layout, publication status and SEO metadata. Optional cover images must be authorized for use. Do not upload student identity documents, secrets or confidential materials: CMS images reside on public storage.
- Review Site Settings for branding and discovery. Public indexing has been enabled by owner decision; do not toggle it casually. Review sitemap and Search Console reports after publication. No indexing or ranking guarantee follows from sitemap submission.

## Operational checks

Use the existing read-only launch:check and media:audit commands from the active Laravel release with the correct site user and PHP runtime. Investigate warnings; absence of published guides is optional for initial launch. Review actual CTA destinations independently. See NATIVE_DEPLOYMENT.md for FASTPANEL runtime boundaries and PRODUCTION.md for general security and recovery requirements. Never seed demo data, reset volumes, change APP_KEY or restore into the live database.

## Maintenance and recovery

- Check GitHub security alerts and run composer audit --locked --no-interaction and npm audit --package-lock-only --include=dev --audit-level=high against the approved checkout when fresh security evidence is needed. Review lower-severity findings too. Do not update lockfiles indiscriminately.
- Keep an independently retained approved native release, checksum, protected environment and encrypted database/media backups. CI artifact retention is finite. Rehearse restores in an isolated environment, not production.
- Public launch was accepted with a recovery exception in [#4](https://github.com/fusumivietnam/student-perks-laravel/issues/4#issuecomment-7776611879); actual full recovery and latest off-host verification remain deferred, not passed. Do not treat CI fixture restores as production recovery.
- Record verified defects and evidence in GitHub Issues; use existing CI and exact-head approval before merge. Source freeze remains active. Only verified defects, security, data integrity and launch blockers justify runtime changes. Production rollout requires separate owner approval.
- Monitor public health, HTTPS, search indexing and actual user performance as evidence becomes available. Search Console access and native production acceptance remain separate from CI.

See DELIVERY.md and SOURCE_OF_TRUTH.md for engineering workflow. The audit and maintenance handover acceptance is tracked in [#160](https://github.com/fusumivietnam/student-perks-laravel/issues/160).
