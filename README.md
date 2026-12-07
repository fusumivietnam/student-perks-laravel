# Student Access Hub — Laravel 13

Self-hosted information directory for student benefits, education discounts, trials, credits, resources and partner offers. The site **publishes offers and sends visitors to partner websites**. Student verification and redemption happen on partners' own sites. No public student accounts or document collection.

## Project ownership

Student Access Hub is a personal, independently maintained application, not an open-source project. The application package metadata declares `proprietary`; this does not change the licenses of Laravel, Filament or other third-party components, or revoke any rights previously granted under applicable licenses. Preserve upstream license and copyright notices. Public repository visibility is not an invitation to reuse the application's original code. Repository access and any formal licensing terms are owner decisions.

## Architecture locked

| Layer | Choice |
|---|---|
| Application | Laravel 13, PHP 8.5, Blade + Livewire |
| Admin CMS | Filament 5 |
| Data | PostgreSQL 18 only, self-hosted |
| Containers | Docker Compose, shared Nginx and PHP-FPM Docker runtime |
| Assets | Tailwind + Vite |
| Media / cache | Local filesystem / Laravel file cache |
| Hosting | Native FASTPANEL / PHP-FPM on the current VPS; Docker VPS with TLS proxy also supported |
| Optional later | Redis, object storage, managed PostgreSQL, queue workers |

**No SQLite, MySQL, Supabase, Vercel, TinyFish or student verification services required.**

## Implementation and launch status

The application provides public offer discovery, brand/category pages, editorial CMS, publication controls, partner-link review, SEO and media handling. See [delivery contract](docs/DELIVERY.md) and [open launch issues](https://github.com/fusumivietnam/student-perks-laravel/issues?q=is%3Aissue+is%3Aopen) for remaining acceptance work. Automated CI does not establish real-device UAT, editorial approval or production readiness. GitHub Issues/PRs hold live evidence; this README is not a status tracker.

## Private preview (no production domain required)

Prefer one existing GitHub Codespace across computers. Its startup watcher synchronizes clean main after exact-revision push CI succeeds and starts or recovers the private preview without repeated manual commands. Local Docker is a fallback: use `bash scripts/preview.sh --update` for an intentional update after starting Docker. Codespaces port 8080 stays **Private** by default. See [Preview guide](docs/PREVIEW.md) for setup, admin access and safe test-data handling.

## Docker quick start

```bash
cp .env.docker.example .env
# Set APP_KEY (random 32-byte base64 Laravel key) and DB_PASSWORD in .env
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
docker compose -f compose.yaml -f compose.dev.yaml exec app php artisan migrate --force
```

Then open http://localhost:8080. All application PHP runs in Docker; installing PHP/PostgreSQL directly on your host is unnecessary.

## Production deployment

The current production deployment uses native FASTPANEL, PHP 8.5-FPM, Nginx and PostgreSQL. Follow the [native release guide](docs/NATIVE_DEPLOYMENT.md): verify the CI artifact, prepare a separate release, preserve the existing key and persistent storage, and switch the document root only after backup, rollback planning and owner approval.

Docker production remains supported as an alternative. For a fresh Docker production installation use `docker compose -f compose.yaml -f compose.production.yaml` consistently, with a distinct production `.env`, HTTPS reverse proxy and persistent volumes. Follow the [production guide](docs/PRODUCTION.md); do not apply the production override to existing data expecting automatic role conversion.

CI does not deploy production. See [Docker guide](docs/DOCKER.md) for development and container details.

## Filament CMS admin (M1)

After setting up Docker, create an administrator using Laravel and Filament's built-in commands (no public registration):

```bash
docker compose exec app php artisan make:filament-user
docker compose exec app php artisan tinker
```

Inside Tinker, promote **only** your intended admin email: `App\\Models\\User::where('email', 'admin@example.com')->update(['is_admin' => true]);` (replace the example address). Then sign in at `/admin`. Regular users cannot access the admin panel; never seed default production credentials.

## GitHub source of truth

The GitHub repository is authoritative, not chat conversations. [SOT policy](docs/SOURCE_OF_TRUTH.md) defines precedence. Roadmap management belongs in **GitHub Projects V2**, with [GitHub Issues](https://github.com/fusumivietnam/student-perks-laravel/issues) and linked PRs as work items. See [Project configuration and integration status](docs/GITHUB_PROJECT.md). [Project #5](https://github.com/users/fusumivietnam/projects/5) is the registered central planning URL. Board configuration and Issue lifecycle evidence are documented in `docs/GITHUB_PROJECT.md`; direct connector access to Project fields and PR automation evidence remain limited.

## Configuration and UI policy

Editable business content and branding belong in validated CMS settings; deployment-specific values and secrets belong in Laravel configuration and `.env`; TLS and server controls belong in infrastructure. Centralize presentation tokens and reuse Blade/Filament components. Site-wide settings, indexing controls and expanded SEO configuration are implemented; populated preview and production acceptance remain separate gates. See [product specification](docs/PRODUCT.md) and [architecture](docs/ARCHITECTURE.md).

## Documentation

| Topic | Reference |
|---|---|
| Product and acceptance | [Product](docs/PRODUCT.md), [Delivery](docs/DELIVERY.md) |
| Architecture and dependencies | [Architecture](docs/ARCHITECTURE.md), [Stack references](docs/STACK_REFERENCES.md) |
| Local preview | [Preview](docs/PREVIEW.md), [Docker](docs/DOCKER.md) |
| Production and recovery | [Native deployment](docs/NATIVE_DEPLOYMENT.md), [Docker production](docs/PRODUCTION.md) |
| Governance | [Agent rules](AGENTS.md), [Source of truth](docs/SOURCE_OF_TRUTH.md), [Project setup](docs/GITHUB_PROJECT.md) |

## Development policy

Feature-first delivery: Filament resources for content, Laravel form requests/policies, Eloquent relationships and Livewire reusable components. Avoid custom-built CRUD panels, student identity systems and unnecessary background services. Reference the [old frontend](https://github.com/fusumivietnam/student-perks-hub) for visual/editorial ideas only.
