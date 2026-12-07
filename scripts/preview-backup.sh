#!/usr/bin/env bash
# Private Codespaces snapshot; no production, no automatic restore or pruning.
set -euo pipefail
umask 077
cd "$(dirname "$0")/.."
[[ -n "${CODESPACE_NAME:-}" ]] || { echo "Codespaces preview only." >&2; exit 1; }
[[ -f .env ]] && grep -Fxq 'APP_ENV=local' .env || { echo "Refusing non-local or missing .env." >&2; exit 1; }
grep -Fxq "APP_URL=https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}" .env || { echo "Refusing non-preview APP_URL." >&2; exit 1; }

root="/workspaces/.student-perks-preview-backups/$CODESPACE_NAME"
mkdir -p "$root"
chmod 700 "$root"
stage="$(mktemp -d "$root/.partial-XXXXXXXX")"
trap 'rm -rf -- "$stage"' EXIT
# Check actual running app environment too, not merely the checkout.
[[ "$(docker compose exec -T app printenv APP_ENV)" == local ]] || { echo "Refusing non-local running app." >&2; exit 1; }
docker compose exec -T db sh -ec 'pg_dump -Fc -U "$POSTGRES_USER" -d "$POSTGRES_DB"' > "$stage/database.dump"
test -s "$stage/database.dump"
docker compose exec -T db pg_restore --list < "$stage/database.dump" > "$stage/database-toc.txt"
grep -q 'TABLE DATA.*public users' "$stage/database-toc.txt"
docker compose exec -T app tar -czf - -C /var/www/html/storage app > "$stage/storage-app.tar.gz"
tar -tzf "$stage/storage-app.tar.gz" > /dev/null
cp .env "$stage/environment.env"
chmod 600 "$stage/environment.env"
git rev-parse HEAD > "$stage/REVISION"
(cd "$stage" && sha256sum database.dump database-toc.txt storage-app.tar.gz environment.env REVISION > SHA256SUMS && sha256sum -c SHA256SUMS)
destination="$root/$(date -u +%Y%m%dT%H%M%SZ)-${stage##*-}"
mv -- "$stage" "$destination"
trap - EXIT
echo "PASS: preview snapshot verified: $destination"
echo "Private files; never commit or share environment.env or database.dump."
