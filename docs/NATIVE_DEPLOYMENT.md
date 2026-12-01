# Native FASTPANEL deployment

Alternative to [Docker production](PRODUCTION.md). Use PHP 8.5-FPM, PostgreSQL 18 and Nginx managed by FASTPANEL. Docker and Node are not required on the VPS. CI produces a package after existing tests, image and recovery checks; CI does not deploy. Production rollout requires owner approval.

## Release provenance

Download the native-release artifact from a successful Laravel CI run on main at the approved full SHA. PR runs exercise packaging but do not publish a deployable archive. Retention is 14 days; retain approved artifacts off-host. Extract the outer Actions ZIP outside the website. Verify `sha256sum -c SHA256SUMS` there and compare the archive filename and extracted REVISION with the approved SHA. A checksum is an integrity check, not an independent signature. Do not use a package from an untrusted run.

The archive contains tracked runtime source, production vendor dependencies and compiled Vite/Filament assets from the tested image; it excludes the runner .env, test database, runtime caches and uploaded media. No Node build or Composer install is required on the server. Check platform requirements using the actual site PHP executable before activation.

## First installation

Keep the site private using FASTPANEL access restrictions and disable the temporary public link. Configure the dedicated site user, PHP 8.5-FPM and document root ending in public/. Verify the effective Nginx config, not just the panel field. Do not expose the application root. Confirm TLS and the approved hostname before login. PostgreSQL is local only; create a dedicated non-superuser application role and database via FASTPANEL. Never use the panel's postgres administrator credentials in Laravel.

As site user, extract the verified archive into a **new empty directory outside the served document root** (not over an existing installation). Preserve the panel placeholder and all existing data. Example from the actual release directory:

```bash
PHP=/opt/php85/bin/php
"$PHP" /usr/local/bin/composer check-platform-reqs --no-dev
umask 077
cp .env.production.example .env
chmod 600 .env
```

Edit .env locally with a secure editor: APP_NAME="Student Access Hub", APP_ENV=production, APP_DEBUG=false, APP_URL=https://the-approved-domain, TRUSTED_HOSTS=the-approved-domain, TRUSTED_PROXIES= (empty for direct Nginx TLS), DB_CONNECTION=pgsql, DB_HOST=127.0.0.1, DB_PORT=5432, DB_DATABASE and DB_USERNAME matching the panel, unique DB_PASSWORD, LOG_CHANNEL=daily, LOG_LEVEL=warning, LOG_DAILY_DAYS=14, SESSION_SECURE_COOKIE=true, CACHE_STORE=file, SESSION_DRIVER=file, QUEUE_CONNECTION=sync, GA4_ENABLED=false. Remove unused Compose-only variables. Keep secrets out of terminal output and Git. Generate APP_KEY once for a fresh installation; retain the original key when migrating an existing application.

```bash
"$PHP" artisan key:generate
"$PHP" artisan package:discover
"$PHP" artisan storage:link
"$PHP" artisan optimize
```

Run key:generate ONLY on a fresh installation with no existing key or encrypted data. Ensure storage and bootstrap/cache are writable by the dedicated FPM user, not world-writable. Verify the public/storage link points only to storage/app/public. Before migration, verify target DB identity and backup. For an approved empty DB use artisan migrate --force; for an approved full dump restore into an empty DB first (do not migrate before restoring), then run pending migrations. Never run migrate:fresh or seed demo users/content in production. Create the intended admin as described in README, or restore approved data. Do not expose login until HTTPS is verified.

## Activate and verify

Use FASTPANEL to point the site at the release public directory after verifying permissions and PHP runtime. Confirm the panel permits the proposed path; if not, stop and use a reviewed panel-compatible activation plan. Keep previous release, environment and persistent storage outside public. For later releases, prepare separately, preserve the original APP_KEY and persistent storage (including private media), review migration compatibility, take a verified database/media backup, then switch the document root during an approved maintenance window. Never overwrite the active directory or assume a code rollback reverses migrations. Roll back by switching to the previous compatible release; incompatible database changes require a separately approved restore plan.

Match the security behavior of docker/nginx/default.conf using supported FASTPANEL per-site settings: Laravel front-controller routing, only index.php executable, deny other PHP files including uploads, deny dotfiles, 12 MiB request limit, nosniff, SAMEORIGIN and referrer policy. Preserve panel-managed TLS and FastCGI socket; do not paste Docker resolver/upstream settings. Verify nginx -t before reload. Inspect actual configuration for duplicate/conflicting locations and test with harmless probes. Reject unknown hosts. Test /up, /, /offers, /articles, /admin/login, Vite/Filament assets, media, robots and sitemap; confirm sensitive paths return 403/404 and uploaded PHP never executes. Verify secure cookies, canonical HTTPS links, no debug output and correct FPM user/modules. Run artisan launch:check and media:audit; review actual content and partner destinations. Record actual resource usage and existing site regression checks.

## Backup and launch gate

Before public launch, take a PostgreSQL custom-format dump and archive persistent media and protected environment/key separately. Store encrypted copies off-host. Verify checksums and restore into a separate empty database with restricted application ownership using pg_restore --exit-on-error --no-owner --no-privileges --role=<application-role> under the authorized database administrator, with appropriate schema privileges. Verify row counts, ownership, migrations and restored media checksums. Do not overwrite the live database. FASTPANEL backup coverage must be verified rather than assumed. See PRODUCTION.md for shared acceptance principles. CI success is not native runtime acceptance or permission to launch.
