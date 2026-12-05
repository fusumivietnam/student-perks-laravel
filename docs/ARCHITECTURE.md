# Architecture decisions (binding)

## Runtime and portability

Application: Laravel 13 / PHP 8.5 production and CI (Composer supports PHP 8.3+) / PostgreSQL 18 / Blade + Livewire / Tailwind / Filament 5 admin. Frontend builds use Node 26.

Dev and VPS: Docker Compose with separate **Nginx**, **PHP-FPM** and **PostgreSQL 18** containers. Same PHP 8.5 runtime, database family, extensions and Composer lockfile. Dev overlay mounts files and uses Vite as appropriate. Production serves a built image; no code edits on live hosts.

Control-panel option: install matching PHP/extensions, configure public document root, Composer dependencies, scheduler and PostgreSQL connection. Docker parity is not guaranteed on native panels; feature code must not depend on container-only runtime APIs.

## Infrastructure constraints

Database: PostgreSQL 18 only, private Docker network / local socket. Migrations are schema source of truth. Credentials external to Git. Index common slug/status/brand/category filters. Use database constraints to protect content.

Media: Laravel public filesystem, persistent volume and storage symlink; image resizing/optimization through a compatible package ONLY when content performance requires it.

Cache: file cache; sessions file; sync queue until truly asynchronous jobs are justified. Reevaluate if traffic or task latency warrants it. Avoid extra services at launch.

HTTP: Nginx public-facing, PHP-FPM internal, public root `public/`, deny hidden files. TLS terminates at proxy/reverse proxy before public launch.

Deployment: build/test immutable application image, run migrations intentionally, restart services, smoke test. Keep PostgreSQL and uploads persistent. Do not publish 5432. Do not use `docker compose down -v` against real data.

## Configuration and presentation boundaries

For the owner-requested pre-launch configuration work, prefer a small typed settings record and native Filament page backed by PostgreSQL. Use a single source for defaults, validate writes, resolve values consistently per request, and add cache only if measurement justifies it. Preserve existing records during additive migrations; include settings and uploaded branding media in backup/restore and media audits. Do not introduce a generic key-value framework or dependency unless the concrete need justifies it.

Runtime secrets, APP_URL, trusted hosts/proxies and deployment configuration stay in `.env` and Laravel config. TLS/HSTS and server policies stay in Nginx/FASTPANEL. Semantic Tailwind tokens and shared Blade components own presentation; CMS settings own editable branding/editorial values, not arbitrary CSS or scripts. Authorization, publication visibility and private indexing protection are code invariants. Existing analytics consent is mandatory when enabled.

The current VPS uses the native FASTPANEL release path described in [native deployment](NATIVE_DEPLOYMENT.md); Docker remains the development/CI runtime and an alternative production deployment. New features must remain portable across both.

## CMS media lifecycle

For a read-only inventory, run `docker compose exec -T app php artisan media:audit`. It counts CMS references (including drafts), invalid paths, missing files, shared paths, stored files/bytes and unreferenced candidates in public `brands/`, `articles/` and `branding/`. Optional null image fields are excluded. The command does not inspect file contents, prove backups, or authorize deletion; retained media or references outside CMS image fields may be intentional. Run during a quiet editorial window for a consistent operational snapshot. It is informational, not an automatic launch gate or scheduled task.

Brand logos, article covers and site branding images are optional, human-reviewed uploads on Laravel's `public` filesystem disk. Filament restricts new uploads to JPEG, PNG, or WebP, at most 4 MB per file. Public pages reuse saved image paths and fall back when files are absent. Keep SVG and other active content types out of editor uploads.

Docker Compose mounts a persistent `app-storage` named volume at `/var/www/html/storage` in PHP-FPM and read-only in Nginx. The app entrypoint creates `public/storage` pointing to `storage/app/public`; Nginx serves `/storage/*` without a PHP route. Uploaded images **must not** be baked into the immutable release image. The public release-assets volume is distinct, and entrypoint refreshes its assets without deleting uploads.

The existing Compose CI smoke test verifies the PHP worker user can write an image into persistent storage, Nginx serves byte-for-byte identical content, and the image remains available after PHP-FPM container recreation. This proves the disposable CI stack, **not** Production storage health. Before launch, separately verify a real Filament upload, the public image URL, filesystem permissions, retention across an approved deployment, and storage backup/restore. Never run `docker compose down -v` on live data.

## Preferred packages

| Need | Preferred choice | Constraint |
|---|---|---|
| CMS | Filament 5 | Confirm Composer compatibility with Laravel 13 |
| Dynamic filters | Livewire | Only where plain server-rendered links/forms fall short |
| Authorization | Laravel Gates/Policies | Spatie permission only if role complexity increases |
| SEO | Laravel layout components and metadata | Add SEO package only if it demonstrably reduces repetition |
| Sitemap | Existing Laravel controller/XML response | Already implemented; add a package only for a demonstrated functional gap |
| Media | Laravel filesystem first | Add Spatie Media Library only if conversions/collections are needed |
| Testing | Laravel tests / PHPUnit or Pest from skeleton | Avoid duplicate test frameworks |
| Formatting | Laravel Pint | Run on edited PHP files |

Avoid dependency-heavy starter kits, service wrappers and reinvented CMS/forms/tables.

## Decisions deferred

Managed services, caching cluster, horizontal scaling, advanced background jobs, multilingual system, automated import pipelines, analytics tracker, enterprise IAM. Document new decisions before introducing them.

## Verified foundation

Laravel 13 skeleton and Composer/npm lockfiles are committed on main in [PR #7](https://github.com/fusumivietnam/student-perks-laravel/pull/7). CI verified PostgreSQL 18 tests/migrations and Docker Compose HTTP smoke. Continue through ordinary PR CI, not scaffold bootstrap.

## Source dependency references

See [STACK_REFERENCES.md](STACK_REFERENCES.md) for the direct dependency inventory, the authority of the two lockfiles, and links to the official vendor documentation. See [SWOT_2026-11-07.md](SWOT_2026-11-07.md) for a historical engineering risk assessment; current risks and progress belong in GitHub Issues/PRs. Neither document introduces a runtime dependency.
