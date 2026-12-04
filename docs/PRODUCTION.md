# Production deployment and release checks (M4)

## Deployment boundary

CI builds and tests images but **does not deploy**. Deploy to a VPS only after confirming TLS domain, server access and approved production rollout. PHP 8.5-FPM, PostgreSQL 18, Node 26 build, Nginx. App listens on `127.0.0.1:8080` by default so TLS must terminate at a separately configured, trusted reverse proxy. Do not publish port 5432.

## Shared VPS / production override

Use Compose v2.24.4 or newer (`!override` port replacement). For a fresh production installation, use `docker compose -f compose.yaml -f compose.production.yaml` consistently for every command below (including backup, migration and rollback). Select a unique Compose project name per installation (`-p` or `COMPOSE_PROJECT_NAME`) BEFORE creating volumes; changing it later points to different resources. Keep that name stable. Assign a unique `PRODUCTION_HTTP_PORT` per project. Run a shared host reverse proxy on 80/443; upstreams are loopback only. Never share application credentials, networks or volumes across unrelated projects. Containers share the host kernel and do not provide VM-grade isolation.

The override sets starting CPU/memory ceilings (web 128 MiB, app 768 MiB, database 512 MiB), local rotating Docker logs and on-demand PHP-FPM with four children. These are unbenchmarked starting budgets, not throughput guarantees; measure `docker stats`, disk, memory pressure and response latency on the actual host. Do not run concurrent image builds on a small VPS. Use a distinct strong `POSTGRES_ADMIN_PASSWORD` and `DB_PASSWORD`. The app role may create and own its application tables for migrations but cannot create databases/roles or act as superuser. Bootstrap credentials stay in the database container. The initialization script only runs on an empty PostgreSQL data volume. **Never apply this override to an existing preview or production database expecting role conversion.** Existing data requires an approved backup/restore or explicit role migration. Failed initialization must be investigated before proceeding; never reset a real volume.

For a fresh production database, restore approved content with ownership assigned to the application role (e.g. `pg_restore --no-owner --no-privileges --role=student_perks` authenticated as the bootstrap administrator against an empty target database, using the actual configured role name). Do not restore over a migrated schema without a reviewed restore plan. Exclude demo content and credentials. Validate role permissions and migrations before public exposure. The host proxy must overwrite untrusted forwarding headers and match approved domains only. Verify the real bridge gateway before setting trusted proxies. Maintain independent off-host backups for each project. A host outage still affects both projects.

## One-time VPS setup

1. Install supported Docker Engine with Compose plugin and provision persistent disk for Docker volumes.
2. For a fresh installation using the production override, copy `.env.production.example` to an untracked `.env`. Set `APP_URL=https://your-domain`, strong unique `DB_PASSWORD` and distinct `POSTGRES_ADMIN_PASSWORD`, and a random Laravel APP_KEY, generated with `printf 'base64:%s\n' "$(openssl rand -base64 32)"`. Never rotate an existing APP_KEY casually: this invalidates encrypted sessions/data.
3. Keep `LOG_LEVEL=warning` in the production `.env`; Docker Compose forwards it to the Laravel `stderr` logger. Use `docker compose -f compose.yaml -f compose.production.yaml exec -T app php artisan config:show logging.channels.stderr` to verify the effective runtime level; do not mistake the host `.env` value for container configuration. Configure and test HTTPS certificates in the VPS reverse proxy before exposing public DNS. Forward a validated public `Host`, `X-Forwarded-Proto: https` and, when appropriate, `X-Forwarded-Port: 443`. Keep `SESSION_SECURE_COOKIE=true` in the production `.env` so login/session cookies are never sent over plain HTTP; local preview retains its HTTP-compatible default. Set `TRUSTED_PROXIES` to the actual proxy IP/CIDR addresses visible to Laravel (comma-separated) only after confirming the network topology. Empty means forwarded headers are ignored. Never use `*` or client address ranges. Set `TRUSTED_HOSTS` to the approved public hostname(s), comma-separated and without scheme/port (for example `example.com,www.example.com`); this enables Laravel exact-host rejection independently of the edge proxy. Configure the TLS reverse proxy to reject unknown hosts too. Edge proxy must overwrite untrusted inbound forwarded headers. Laravel trusts the forwarded protocol/port but not forwarded Host or IP. Verify HTTPS navigation, CSS/JS, sitemap, Filament `/admin` redirects and cookies on the final domain.
4. Confirm `docker compose -f compose.yaml -f compose.production.yaml config --quiet`, then `docker compose -f compose.yaml -f compose.production.yaml up -d --build`.
5. Run migrations intentionally: `docker compose -f compose.yaml -f compose.production.yaml exec -T app php artisan migrate --force`. Create admin with Filament CLI and set `is_admin=true` **only for the intended account**, as described in README. Never seed default production credentials.
6. Populate reviewed Brands/Categories/Offers and legal Pages (privacy, terms, contact, about, disclaimer) in Filament before launch. Test their public routes, outbound HTTPS links, robots and sitemap.
7. Smoke-check `/up`, `/`, `/offers`, `/articles`, `/admin/login` and media URLs over the final HTTPS domain. Test desktop/mobile and keyboard access manually; CI HTTP checks alone do not verify visual accessibility.

## Read-only content readiness audit

Once editorial content is populated, run `docker compose -f compose.yaml -f compose.production.yaml exec -T app php artisan launch:check` on a preview/staging environment with the intended content database. This command **only reads CMS tables**, does not send network requests and does not mutate records.

- **BLOCK / nonzero exit**: a missing/unpublished **or empty** About, Privacy, Terms, Contact or Disclaimer page; no currently visible offers; visible offers missing title/summary/description or eligibility/redemption steps; published brands, categories, current offers, articles or pages with legacy URL-unsafe slugs; visible partner links not manually reviewed in the past 90 days; invalid or non-HTTPS visible partner URLs
- **WARN**: there are no published guides (optional for initial launch)
- **PASS / exit 0**: automated content checks pass, **not** authorization to deploy or a claim that partner URLs work

Before launch, a human still must review the actual legal copy, offer claims and outbound partner destinations; audit timestamps only represent prior human confirmation. Separately verify responsive/keyboard browser behavior, real media uploads, final HTTPS/TLS/DNS, an out-of-host backup and isolated restore rehearsal. Do not add `launch:check` as an unconditional CI gate against CI's intentionally empty seeded database.

For a read-only image-reference inventory, use `docker compose -f compose.yaml -f compose.production.yaml exec -T app php artisan media:audit`. Inspect missing/invalid references; unreferenced files are candidates only, not deletion instructions. See [media lifecycle](ARCHITECTURE.md#cms-media-lifecycle). This report does not replace upload or restore verification.

## Safe repeatable release

Before any migration or application image replacement, make a **verified recoverable** database and media backup; maintain at least one out-of-host copy. For a small deployment, a manual dump is acceptable initially:

```bash
# Execute on the VPS from project directory; treat outputs as sensitive.
docker compose -f compose.yaml -f compose.production.yaml exec -T db sh -c 'exec pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc' > student-perks-predeploy.dump
# Back up the persistent uploaded media (do not delete or reset the Docker volume).
docker compose -f compose.yaml -f compose.production.yaml run --rm --no-deps --entrypoint tar app -czf - -C /var/www/html/storage app/public > student-perks-media.tar.gz
```

Verify both files are nonempty and copy to secure off-host storage. A dump file on the VPS alone is **not** a disaster recovery backup. Restrict access and retention for both files.

After approval and backup, update image and services, migrate and smoke:

```bash
docker compose -f compose.yaml -f compose.production.yaml build app
docker compose -f compose.yaml -f compose.production.yaml up -d --no-build
docker compose -f compose.yaml -f compose.production.yaml exec -T app php artisan migrate --force
curl -f https://your-domain/up
```

**Rollback:** deploy the previously verified Git commit/image. If a migration changed the schema incompatibly, rolling back the app image alone may be unsafe. Restore the pre-deploy database dump and uploads in a **controlled maintenance window**, only after verifying destination identity and recovery impact. Never use `docker compose down -v` or `migrate:fresh` in production.

Restore rehearsal (in **isolated throwaway environment only**) must be completed before declaring M4 DONE. Initialize an empty database with the production application role and schema grants first; restore with `pg_restore --exit-on-error --no-owner --no-privileges --role=<application-role>` as the bootstrap administrator. Verify restored table ownership, sample rows, writes, identity sequences and Laravel migrations as the application role. Extract media into isolated storage and verify content and worker access. Never restore over a live or migrated database, and never issue `pg_restore --clean` against production. CI rehearsal uses disposable fixtures and is not a substitute for restoring actual off-host backups.

## Readiness gate

- [ ] Real VPS provisioned, TLS and domain verified.
- [ ] Production secrets configured, only localhost proxy port exposed, no database exposure.
- [ ] PostgreSQL and uploads volumes survive restart/redeploy.
- [ ] Legal/editorial content ready and admin login secured.
- [ ] Off-host backup copied and restore rehearsal successful.
- [ ] Responsive/keyboard/manual browser acceptance complete.
- [ ] Final-domain HTTPS smoke, migration and rollback plan verified.

CI proves the container build, migrations, unit/integration tests, secure Nginx responses and local HTTP smoke. **It cannot prove** TLS, off-host backup, domain or actual VPS deployment.
