# Student Access Hub Constitution

## Core Principles

### I. Product Scope and Evidence
The product is a public editorial directory, not a student verifier, issuer or reseller. Preserve the approved scope in docs/PRODUCT.md; owner approval is required for expansion. GitHub code, locked dependencies, Issues, Project #5 and checked CI are authoritative. Never treat generated specs as proof of implementation or partner availability.

### II. Native, Minimal Architecture
Use Laravel 13, Filament 5, Blade, Livewire, Tailwind and PostgreSQL 18; preserve native FASTPANEL and Docker portability. Prefer framework-native capabilities, KISS, DRY and YAGNI. Justify new dependencies, services or abstractions against concrete gaps. Do not introduce runtime dependencies for Spec Kit.

### III. Security and Data Integrity (NON-NEGOTIABLE)
Preserve authorization, draft privacy, input validation, official HTTPS destination rules, 90-day manual partner review, URL aliases, transactions and data constraints. No fabricated review evidence, arbitrary executable CMS content, exposed secrets or destructive production actions. Migrations and locked dependencies remain authoritative; preserve databases and media.

### IV. Verified Quality and Accessibility
Each approved change includes relevant regression coverage on PostgreSQL, coding standards and mandatory CI for its exact PR head. Preserve responsive, keyboard-accessible public/admin flows, SEO and indexing restrictions. Distinguish CI, owner UAT, production evidence and launch approval. Do not weaken checks to pass.

### V. Releasability and Operational Restraint
One cohesive PR per outcome; squash merge only after required CI and review. Use existing workflows and cache. Do not create duplicate trackers or unnecessary builds. Production deployment, paid services, destructive actions and architecture changes require owner approval. Runtime freeze permits only verified defects, security, data integrity and launch blockers unless the owner explicitly expands scope.

## Binding Constraints
AGENTS.md and docs/SOURCE_OF_TRUTH.md, PRODUCT.md, ARCHITECTURE.md and DELIVERY.md are the detailed project contracts. The constitution summarizes rather than replaces them. M4 remains on HOLD; issue #157 authorizes governance-only changes independently. Frozen production revision: a013be60b2ba10a0a022881d280058e31d32b533. Do not activate indexing or deploy through Spec Kit.

## Development Workflow
Link each approved substantive change to a GitHub Issue. Specify measurable user outcomes and compatibility boundaries, clarify material ambiguity, plan against existing architecture, create feature-local tasks, analyze consistency, implement tests/code and verify convergence. Use a shorter path for small verified repairs. Review requirements independently of implementation evidence. Follow the existing CI/PR and owner acceptance gates. Do not create speculative features simply to exercise tooling.

## Governance
Owner approval governs scope and amendments. Resolve conflicts against the binding project contracts before implementation, documenting approved exceptions in the linked Issue/PR. Amendments require review and the existing required CI. GitHub Project #5 is the roadmap; no duplicate status tracker. This constitution is a repository governance artifact, not launch authorization.

**Version**: 1.0.0 | **Ratified**: 2026-12-08 (owner-approved governance adoption; PR acceptance pending) | **Last Amended**: 2026-12-08
