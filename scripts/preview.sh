#!/usr/bin/env bash
# Private preview on a laptop or GitHub Codespaces.
set -euo pipefail
cd "$(dirname "$0")/.."
source scripts/preview-image.sh

rebuild=false
update=false
for arg in "$@"; do
  case "$arg" in
    --rebuild) rebuild=true ;;
    --update) update=true ;;
    *) echo "Usage: bash scripts/preview.sh [--update] [--rebuild]" >&2; exit 2 ;;
  esac
done

for command in docker openssl awk curl; do
  command -v "$command" >/dev/null || { echo "Missing required command: $command" >&2; exit 1; }
done
docker compose version >/dev/null
if ! docker info >/dev/null 2>&1; then
  echo "Docker daemon unavailable. Start Docker Desktop / Docker Engine, or resume the existing Codespace. Source and data unchanged." >&2
  exit 1
fi

if [[ "$update" == true ]]; then
  command -v git >/dev/null || { echo "Git is required for --update." >&2; exit 1; }
  # Never discard local modifications or force reset; pull must fast-forward.
  git pull --ff-only
fi

command -v git >/dev/null || { echo "Git is required to identify the source version." >&2; exit 1; }
PREVIEW_SOURCE_SHA="$(git rev-parse HEAD)"
export PREVIEW_SOURCE_SHA
echo "Source revision: ${PREVIEW_SOURCE_SHA:0:12}"


# Never transform a production installation into a preview.
if [[ -f .env ]] && grep -Eq '^APP_ENV=production[[:space:]]*$' .env; then
  echo "Refusing production .env. Run preview in a separate checkout." >&2
  exit 1
fi

# A prior snapshot is evidence of an initialized preview. Never silently recreate
# missing data volumes after a devcontainer rebuild.
if [[ -n "${CODESPACE_NAME:-}" ]]; then
  backup_root="/workspaces/.student-perks-preview-backups/$CODESPACE_NAME"
  if [[ -d "$backup_root" ]] && compgen -G "$backup_root/*/SHA256SUMS" >/dev/null; then
    for volume in student-perks_postgres-data student-perks_app-storage; do
      if ! docker volume inspect "$volume" >/dev/null 2>&1; then
        echo "Existing preview snapshot found but $volume is missing. Stop: recover explicitly from $backup_root." >&2
        exit 1
      fi
    done
  fi
  # Snapshot only when there is an existing database; never seed or restore implicitly.
  if docker volume inspect student-perks_postgres-data >/dev/null 2>&1; then
    bash scripts/preview-backup.sh
  fi
fi

if [[ ! -f .env ]]; then
  cp .env.docker.example .env
  chmod 600 .env
  echo "Created untracked .env with separate preview credentials."
fi

set_env() {
  local key="$1" value="$2" file
  file="$(mktemp)"
  awk -v k="$key" -v v="$value" '
    BEGIN { written=0 }
    index($0, k "=")==1 { if (!written) print k "=" v; written=1; next }
    { print }
    END { if (!written) print k "=" v }
  ' .env > "$file"
  cat "$file" > .env
  rm -f "$file"
}

# Preview ports may be forwarded beyond the local machine.
set_env APP_ENV local
set_env APP_DEBUG false
set_env APP_HTTP_PORT 127.0.0.1:8080
if ! grep -q '^APP_KEY=base64:.' .env; then
  set_env APP_KEY "base64:$(openssl rand -base64 32)"
fi
if ! grep -q '^DB_PASSWORD=.' .env; then
  set_env DB_PASSWORD "$(openssl rand -hex 24)"
fi

if [[ -n "${CODESPACE_NAME:-}" ]]; then
  domain="${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
  set_env APP_URL "https://${CODESPACE_NAME}-8080.${domain}"
  echo "Codespaces: use the forwarded 8080 link in the Ports panel; keep visibility PRIVATE."
else
  set_env APP_URL "http://localhost:8080"
  echo "Laptop: open http://localhost:8080."
fi

docker compose config --quiet
app_id="$(docker compose ps -q app)"
running_revision=""
if [[ -n "$app_id" ]]; then
  running_revision="$(docker inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$app_id" 2>/dev/null || true)"
fi

if [[ "$rebuild" == true ]] || ! preview_image_matches "$running_revision" "$PREVIEW_SOURCE_SHA"; then
  echo "Preview image revision: ${running_revision:-unknown}; rebuilding to match local source."
  docker compose up -d --build
else
  echo "Preview runtime inputs unchanged since image ${running_revision:0:12}; skipping rebuild."
  docker compose up -d
fi
docker compose exec -T app php artisan migrate --force
# The read-only checker below owns /up and route/asset readiness checks.
# Avoid a second, redundant HTTP probe in the launcher.
# One command performs update, startup AND acceptance checks.
bash scripts/preview-check.sh

echo "Preview is ready. Admin route: /admin (provision a Filament admin yourself)."
echo "Update from GitHub automatically: bash scripts/preview.sh --update"
echo "Force rebuild for uncommitted changes: bash scripts/preview.sh --rebuild"
