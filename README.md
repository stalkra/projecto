# Projecto

A lightweight, self-contained software project management and issue tracking application — projects, sprints, a Kanban board, unified tickets, threaded discussion, attachments, an activity timeline, and a scoped API for external agents.

Built with **Laravel 13**, **Blade**, **Tailwind CSS 4** and vanilla JavaScript. No SPA framework, no additional runtime services.

## Requirements

- PHP 8.5+
- Composer 2
- Node.js 20+ and npm
- SQLite (default) or MySQL/PostgreSQL

## Setup

### Docker (recommended)

The project ships with a multi-stage image (PHP 8.5 + Apache, with frontend assets built) and a SQLite storage volume.

```bash
docker compose up -d --build
```

Open **http://localhost:8888** — the same origin serves the app and the API under `/api/v1`. On first boot the container runs migrations and seeds the starter team. The database, attachments and logs live in the `projecto-storage` volume.

```bash
docker compose logs -f app       # follow logs
docker compose exec app php artisan migrate
docker compose down              # stop, keep data
docker compose down -v           # stop and reset all data
```

`APP_KEY` is read from the host `.env` when present; otherwise the entrypoint generates one and persists it in the volume.

### Local (without Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Then open `http://127.0.0.1:8000`. For live asset rebuilding, run `composer run dev` instead of `php artisan serve`.

### Demo accounts

The seed creates one real login and four simulated teammates.

| Email | Password | Global role |
| --- | --- | --- |
| `admin1@projecto.test` | `password` | Admin |
| `pm1@projecto.test` | — | Project Manager (dummy) |
| `programmer1@projecto.test` | — | Developer (dummy) |
| `qa1@projecto.test` | — | QA (dummy) |
| `viewer1@projecto.test` | — | Viewer (dummy) |

Sign in with the admin account, or use **Continue as a teammate** on the login screen to act as a dummy user without a password.

## Dummy users and real authentication

The dummy-user simulation is deliberately isolated so it can be removed or replaced later:

- `App\Services\ActorResolver` resolves the acting user.
- A real authenticated user always wins.
- A session-selected dummy user is only used when nobody is authenticated **and** `config('projecto.dummy_users_enabled')` is true.
- The feature is enabled automatically in `local` and `testing`, and disabled elsewhere. Override it with `PROJECTO_DUMMY_USERS=true|false`.
- Disabling it leaves normal session authentication intact; no controllers or policies need to change.

The `is_dummy` flag on `users` marks simulated accounts, and the seeded dummy users have random unusable passwords.

## Roles and permissions

Two layers of authorization are enforced in both the UI and the API.

**Global roles** (`App\Enums\UserRole`): `admin`, `project_manager`, `developer`, `qa`, `viewer`.
Admins manage users and global API keys and can access every project. Project managers can create projects.

**Project roles** (`App\Enums\ProjectRole`): `manager`, `developer`, `qa`, `viewer`.

| Capability | Manager | Developer | QA | Viewer |
| --- | :-: | :-: | :-: | :-: |
| View project, board, tickets | ✅ | ✅ | ✅ | ✅ |
| Create / edit tickets, move status | ✅ | ✅ | ✅ | — |
| Comment and upload attachments | ✅ | ✅ | ✅ | — |
| Manage sprints, members, project API keys | ✅ | — | — | — |
| Delete tickets, moderate comments | ✅ | — | — | — |

Policies in `app/Policies` are the single source of truth; controllers and views ask the same questions.

## Features

- **Dashboard** — assigned work, recent activity and workspace stats.
- **Projects** — create, edit, archive, restore, member management, per-project settings.
- **Kanban board** — drag-and-drop status changes (keyboard-accessible buttons in the ticket view), filters for search, assignee, priority, sprint and type.
- **Backlog and sprints** — plan sprints, start/complete them, move tickets between backlog and sprint, and see per-status counts for each sprint.
- **Unified tickets** — tasks, bugs and features in one table, with sub-tickets (one level of parentage), sequential per-project keys (`PLAT-001`), priority, estimate, due date, labels and assignees.
- **Ticket detail** — Markdown description, acceptance-criteria checklist, threaded comments (five levels), directional relations (`blocks`, `is blocked by`, `depends on`, `implements`, `duplicates`, `relates to`), attachments and a full activity timeline.
- **Attachments** — validated type and size, stored on a private disk, served only through an authorized download route.
- **API keys** — high-entropy `prefix.secret` keys, hash-only storage, one-time plaintext display, rotation and revocation, scopes, per-key rate limiting, project isolation and request auditing.
- **API documentation** — rendered in-app at **Docs → API** from `docs/API.md`.

## API

The API is served from the same origin at `http://localhost:8888/api/v1`. All endpoints require a Bearer key.

```bash
docker compose exec app php artisan projecto:api-key "CI agent" --scope=tickets:read --scope=tickets:write
```

Without Docker, use `php artisan projecto:api-key ...` on the host.

Or create keys in **Settings → API keys** (global) or **Project → Settings → API keys** (project scoped).

Scopes: `projects:read`, `sprints:read`, `tickets:read`, `tickets:write`, `comments:read`, `comments:write`, `activity:read`.

See [`docs/API.md`](docs/API.md) for the full reference, or open **Docs → API** in the app.

## Testing

```bash
php artisan test --compact
```

The suite covers actor resolution, project permissions, ticket numbering and workflow, hierarchy cycles, comments and relations, attachments, API authentication, scopes, project isolation, rate limiting, audit logging, key lifecycle and page rendering.

## Architecture notes

```
app/
  Enums/          Workflow, role and scope enums
  Http/
    Controllers/  Web controllers
    Controllers/Api/V1/  Versioned JSON API
    Middleware/   Actor resolution, API key auth, scopes, audit logging
    Requests/     Validation for web and API
  Models/         Eloquent models (PHP attributes for fillable/hidden)
  Policies/       Authorization rules
  Services/       Actor, project, ticket, comment, attachment, sprint, API key logic
  Support/        Markdown, UI helpers, activity formatting
database/
  migrations/     Normalized schema with foreign keys and indexes
  factories/      Test and seeder factories
  seeders/        Demo data
resources/
  views/          Blade layouts, pages and components
  css/app.css     Tailwind theme and component classes
  js/app.js       Kanban drag-and-drop and small interactions
```

Key design decisions:

- A single `tickets` table stores tasks, bugs, features and sub-tickets, with a nullable `parent_id` and an explicit cycle check.
- Relations are stored once per pair and rendered directionally, with the inverse label computed at display time.
- Ticket keys are generated transactionally from the project key and the next number, so concurrent creates cannot collide.
- API keys act as their creator, so project membership and roles are always enforced, even for global keys.
- Attachments never touch the public disk; downloads pass through a policy check.

## MCP server

`mcp-server/` contains a standalone TypeScript MCP server (SDK v2) that exposes the API to AI agents over stdio or Streamable HTTP. It never touches the database; every operation goes through `/api/v1`.

The server also ships reusable agent skills in `mcp-server/skills/` — slash-command workflows such as `/analyze-ticket`, `/implement-ticket` and `/summarize-sprint` for Claude Code, OpenCode and compatible agents.

```bash
cd mcp-server
npm ci
cp .env.example .env   # set PROJECTO_API_KEY
npm run build
npm start              # stdio
# or
MCP_TRANSPORT=http npm start
```

See [`mcp-server/README.md`](mcp-server/README.md) for the full tool catalog, client configuration, authentication scopes and deployment guide, and [`mcp-server/skills/README.md`](mcp-server/skills/README.md) for the skill catalog and installation instructions.

## License

MIT.
