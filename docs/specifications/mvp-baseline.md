# MVP baseline — reference specification

Frozen runtime reference: [a013be60b2ba](https://github.com/fusumivietnam/student-perks-laravel/commit/a013be60b2ba10a0a022881d280058e31d32b533). This document indexes existing contracts rather than duplicating them or claiming retroactive Spec Kit execution.

## User outcomes and constraints
- Students discover current published education offers through public browse/search/detail pages, with eligibility and redemption guidance.
- Administrators manage offers, brands, categories, pages, articles and site settings in authenticated Filament.
- External providers handle verification, purchases and redemption. Unreviewed or stale destinations have disabled CTA; no public accounts or student identity collection.
- Preserve responsive/accessibility behavior, stable public URLs, draft privacy, indexing control and meaningful empty states.

Authoritative requirements: [PRODUCT.md](../PRODUCT.md). Technical boundaries: [ARCHITECTURE.md](../ARCHITECTURE.md). Acceptance and CI: [DELIVERY.md](../DELIVERY.md). Agent execution rules: [AGENTS.md](../../AGENTS.md).

## Evidence and boundaries
Engineering handoff and production evidence are recorded in [Issue #4](https://github.com/fusumivietnam/student-perks-laravel/issues/4#issuecomment-7500921889). This baseline does not certify current content, launch, legal compliance or a fresh runtime deployment. M4 remains HOLD; partner review, legal operator and remaining manual retention decisions are owner-managed. Governance adoption is tracked independently by [Issue #157](https://github.com/fusumivietnam/student-perks-laravel/issues/157).

Future approved feature specifications should describe the intended delta and compatibility boundaries, not recreate this MVP or duplicate the GitHub roadmap.
