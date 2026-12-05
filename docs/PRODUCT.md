# Product specification — MVP

## Goal / audience

An editorial catalog enabling students to discover genuine education discounts, free plans, trials, credits and promotional offers from external partner sites. The site is an information service and is NOT an issuer, verifier or reseller of benefits.

## Public routes

| Route | Required behavior |
|---|---|
| `/` | Featured/latest offers, featured brands and categories, informative CTA |
| `/offers` | Published offers, full text search, category/brand/type filters, sort, pagination |
| `/offers/{slug}` | Description, eligibility, validity, steps, update date, official partner CTA |
| `/brands`, `/brands/{slug}` | Brand index/profile, published brand offers |
| `/categories/{slug}` | Category intro and offers |
| `/search` | Query results, meaningful empty state |
| `/articles`, `/articles/{slug}` | News/guides and editorial content |
| `/pages/{slug}` | About, contact, privacy, terms, disclaimer; ensure no collision with system routes |
| `/admin` | Authenticated Filament CMS ONLY |

## Offer editorial contract

Minimum fields: title, unique slug, brand, category, summary, full detail, offer type/value, eligibility statement, redemption steps, official HTTPS partner destination, verification/update timestamp, publish status, validity start/end (nullable), SEO title/description. Display expired status and avoid presenting expired offers as current. Correct affiliate/sponsored disclosure where applicable.

Publish only after admin review; hide drafts and disabled items. A visible offer whose partner link is unreviewed, changed or older than 90 days remains discoverable but must **not** render a clickable partner destination until explicitly reviewed again in Filament. This does not claim the target is available. Slugs stable where practical; retain historical public aliases when changing previously publication-enabled URLs, including after temporary unpublication. Draft-only renames do not create public aliases; redirects must resolve only to currently public content. Search result pages and canonical URLs must avoid duplicate indexing.

## Essential admin

CRUD and publish/unpublish for offers, brands, categories, articles and pages; image upload and previews; clear validation; basic dashboard (published/draft/expired counts); admin login and authorization. Avoid building a custom dashboard framework.

## Pre-launch configuration completeness (owner-requested scope)

Provide an admin-editable, validated settings surface for site identity, logo/favicon and default sharing image, homepage/footer editorial copy, default SEO metadata, public indexing mode, bounded crawler policies and webmaster verification tokens. Preserve per-record SEO overrides and extend brand/category metadata where useful. Settings changes must take effect without a source deployment; infrastructure controls and secrets remain outside the CMS. Keep existing GA4 consent and privacy gates. No arbitrary script injection, unrestricted robots directives or automated offer scraping.

Public UI must reuse semantic design tokens and components, keep responsive/keyboard behavior, render meaningful fallbacks and avoid repeated hard-coded branding. Maintain consistent offer type values without losing existing data. Preserve the binding 90-day partner review rule, publication rules and private preview protections. Expose existing launch-readiness checks in admin only if the same rules are reused; do not create a second launch gate.

These are acceptance requirements for upcoming work, not claims of current implementation. Track implementation and evidence in Issue #4 and linked PRs.

The discovery settings preserve existing public indexing by default for backward compatibility. An administrator must explicitly disable indexing during pre-launch preparation and re-enable it only after approval. Disabled indexing leaves public HTML crawlable with noindex and hides sitemap discovery and the sitemap endpoint. Robots exclusions are not authorization; named AI crawler opt-outs are advisory and limited in scope. Webmaster verification accepts plain tokens only.

## Launch acceptance

Content-driven homepage and core browse/search/detail routes; responsive navigation/footer; pagination and accessible controls; good meta titles/descriptions, OG tags, sitemap and robots; privacy/terms/contact; links to partner; meaningful empty/404 states; admin can publish without code changes; tests and VPS deploy verified.

## Explicit exclusions

No student verification, school ID, student signup, saved offers, account portal, on-site checkout, coupon issuance, user comments/submissions, email marketing or scraped offer automation. Do not recreate omitted Next.js routes just to match the previous project.

## Product decision rules

Choose the simplest maintainable implementation. One source of truth for publication state and eligibility copy. Partners remain responsible for availability, conditions and verification. Never promise a deal without editorial qualification.
