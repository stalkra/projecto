# Projecto MCP server

A standalone Model Context Protocol server for the Projecto project management API. It lets MCP-compatible agents discover projects, read tickets and sprint context, write tickets and comments, upload attachments, and use reusable prompts — without touching the Projecto database.

- **Runtime:** Node.js 22.12+ (TypeScript, ESM)
- **SDK:** official MCP TypeScript SDK v2 (`@modelcontextprotocol/server`, `@modelcontextprotocol/node`)
- **Validation:** Zod v4
- **Transports:** stdio and Streamable HTTP
- **Database access:** none — every read and write goes through `/api/v1`
- **API target:** Projecto API v1 (the application in this repository currently runs Laravel 13)

---

## Contents

- [Architecture](#architecture)
- [Installation](#installation)
- [Configuration](#configuration)
- [Authentication](#authentication)
- [MCP client configuration](#mcp-client-configuration)
- [Tool catalog](#tool-catalog)
- [Tool examples](#tool-examples)
- [Resources](#resources)
- [Prompts](#prompts)
- [Agent skills](#agent-skills)
- [Context efficiency](#context-efficiency)
- [Security and audit logging](#security-and-audit-logging)
- [Deployment](#deployment)
- [Troubleshooting](#troubleshooting)
- [Testing](#testing)
- [Laravel API extensions](#laravel-api-extensions)
- [Limitations](#limitations)

---

## Architecture

```text
MCP client / AI host
        │  stdio or Streamable HTTP
        ▼
projecto-mcp
  ├── tools / resources / prompts
  ├── Zod validation
  ├── audit logger
  └── ProjectoApiClient  ── HTTPS + Bearer key ──▶  Projecto /api/v1
                                                       │
                                                       ├── policies + project roles
                                                       ├── services
                                                       └── database
```

The MCP server is stateless. Each HTTP request gets a fresh MCP server instance from a factory; no session state is stored in the MCP process.

---

## Installation

```bash
cd mcp-server
npm ci
cp .env.example .env
npm run build
```

Set a Projecto API key and API URL in `.env`:

```dotenv
PROJECTO_API_URL=http://localhost:8888/api/v1
PROJECTO_API_KEY=pk_xxxxxxxxxx.xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx
```

Generate the key from the application:

```bash
# If Projecto runs with Docker Compose in the repository root:
docker compose exec app php artisan projecto:api-key "MCP agent" \
  --scope=projects:read \
  --scope=tickets:read \
  --scope=tickets:write \
  --scope=comments:read \
  --scope=comments:write \
  --scope=activity:read

# Or locally:
php artisan projecto:api-key "MCP agent" --scope=projects:read --scope=tickets:read
```

Run over stdio (default):

```bash
npm start
# or with TypeScript directly:
npm run dev
```

Run over Streamable HTTP:

```bash
MCP_TRANSPORT=http npm start
# MCP endpoint: http://127.0.0.1:3333/mcp
# Health check: http://127.0.0.1:3333/healthz
```

Inspect interactively with the MCP Inspector:

```bash
npx @modelcontextprotocol/inspector node dist/index.js
```

---

## Configuration

Environment variables are read at startup. A `.env` file in `mcp-server/` is loaded automatically when present.

| Variable | Default | Purpose |
| --- | --- | --- |
| `PROJECTO_API_URL` | `http://localhost:8888/api/v1` | Base URL of the Projecto API, including `/api/v1`. |
| `PROJECTO_API_KEY` | — | Scoped Bearer key. Required for stdio unless client keys are enabled. Never logged. |
| `MCP_TRANSPORT` | `stdio` | `stdio` or `http`. |
| `MCP_HTTP_HOST` | `127.0.0.1` | HTTP bind address. Use `0.0.0.0` in containers. |
| `MCP_HTTP_PORT` | `3333` | HTTP port. |
| `MCP_HTTP_PATH` | `/mcp` | MCP endpoint path. |
| `MCP_AUTH_TOKEN` | — | Bearer token required by the MCP HTTP endpoint. Required when binding beyond localhost. Separate from the Projecto key. |
| `MCP_ALLOW_INSECURE_HTTP` | `false` | Explicitly allow a non-loopback HTTP bind without `MCP_AUTH_TOKEN`. Local testing only. |
| `PROJECTO_ALLOW_CLIENT_API_KEY` | `false` | Allow HTTP callers to supply their own key in `X-Projecto-Api-Key`. |
| `PROJECTO_AGENT_NAME` | `projecto-mcp` | Agent identity sent in `User-Agent` and recorded in audit logs. |
| `PROJECTO_AGENT_ID` | — | Optional agent id sent as `X-Projecto-Agent-Id`. |
| `PROJECTO_API_TIMEOUT_MS` | `15000` | Per-attempt API timeout. |
| `PROJECTO_API_MAX_RETRIES` | `2` | Retries for GET network/5xx failures and all 429 responses. |
| `PROJECTO_MCP_MAX_PAGES` | `10` | Maximum pagination pages followed per tool call. |
| `MCP_MAX_REQUEST_BYTES` | `16777216` | Maximum HTTP request body (16 MiB) and tool input elements. |
| `MCP_ALLOWED_HOSTS` | `localhost,127.0.0.1,[::1]` | Host header allow-list when binding beyond localhost. |
| `MCP_ALLOWED_ORIGINS` | `localhost,127.0.0.1,[::1]` | Origin allow-list for browser-originated requests. |
| `MCP_AUDIT_LOG_PATH` | — | Write JSON-lines audit records to this file instead of stderr. |

---

## Authentication

### API key scopes

Keys are created with explicit scopes and are always subject to the key owner's project membership and role.

| Scope | Grants |
| --- | --- |
| `projects:read` | Projects, project members, sprints and sprint tickets |
| `sprints:read` | Reserved for sprint-focused clients; sprint endpoints currently require `projects:read` |
| `tickets:read` | Tickets, relations, children, attachments list/metadata/download |
| `tickets:write` | Create/update tickets, status, assignee, sub-tickets, relations, attachment upload |
| `comments:read` | Ticket discussions |
| `comments:write` | Add, reply, edit and delete comments |
| `activity:read` | Ticket activity history |

### Rules

- Each agent deployment should use its own key. Do not share a human's key across agents.
- Prefer a project-scoped key (`--project=PLAT`) for agents that only work in one project. Cross-project requests then return `404`.
- The plaintext key is shown once. Store it in a secret manager or environment variable; never commit `.env`.
- Rotate or revoke a key in **Settings → API keys** or **Project → Settings → API keys**. The server reports `401` with an actionable message when a key expires or is revoked.
- To let one HTTP MCP endpoint serve multiple agents, set `PROJECTO_ALLOW_CLIENT_API_KEY=true` and send `X-Projecto-Api-Key: <key>` per request. The server never logs that header.

---

## MCP client configuration

Build first so clients can launch the compiled server:

```bash
cd mcp-server
npm ci && npm run build
```

### Claude Code

Register over stdio:

```bash
claude mcp add projecto \
  --env PROJECTO_API_URL=http://localhost:8888/api/v1 \
  --env PROJECTO_API_KEY=pk_xxxxxxxxxx.xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx \
  -- node /absolute/path/to/projecto/mcp-server/dist/index.js
```

Or add `.mcp.json` at the repository root:

```json
{
  "mcpServers": {
    "projecto": {
      "command": "node",
      "args": ["/absolute/path/to/projecto/mcp-server/dist/index.js"],
      "env": {
        "PROJECTO_API_URL": "http://localhost:8888/api/v1",
        "PROJECTO_API_KEY": "pk_xxxxxxxxxx.xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
        "PROJECTO_AGENT_NAME": "claude-code"
      }
    }
  }
}
```

Register over Streamable HTTP:

```bash
claude mcp add --transport http projecto http://127.0.0.1:3333/mcp \
  --header "Authorization: Bearer $MCP_AUTH_TOKEN" \
  --header "X-Projecto-Api-Key: $PROJECTO_API_KEY"
```

`X-Projecto-Api-Key` is only read when the MCP server was started with `PROJECTO_ALLOW_CLIENT_API_KEY=true`. Otherwise omit that header and configure `PROJECTO_API_KEY` on the server.

### Claude Desktop

Edit `~/Library/Application Support/Claude/claude_desktop_config.json` (macOS) or `%APPDATA%\Claude\claude_desktop_config.json` (Windows):

```json
{
  "mcpServers": {
    "projecto": {
      "command": "node",
      "args": ["/absolute/path/to/projecto/mcp-server/dist/index.js"],
      "env": {
        "PROJECTO_API_URL": "http://localhost:8888/api/v1",
        "PROJECTO_API_KEY": "pk_xxxxxxxxxx.xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
      }
    }
  }
}
```

### Cursor / VS Code / other JSON clients

Use the same `mcpServers` shape, or an HTTP entry:

```json
{
  "mcpServers": {
    "projecto": {
      "type": "http",
      "url": "http://127.0.0.1:3333/mcp",
      "headers": {
        "Authorization": "Bearer ${MCP_AUTH_TOKEN}",
        "X-Projecto-Api-Key": "${PROJECTO_API_KEY}"
      }
    }
  }
}
```

Environment expansion support varies by client. If `${...}` is not expanded, use a secret manager or a client-specific configuration that injects headers at runtime. The `X-Projecto-Api-Key` header is only read when `PROJECTO_ALLOW_CLIENT_API_KEY=true`.

---

## Tool catalog

Every tool returns a JSON text block and structured content in the form `{ "data": ... }`. Collections use `{ "data": { "items": [...], "meta": {...} } }`. Tool failures return `isError: true` with an actionable message.

### Projects

| Tool | Scope | Side effect | Description |
| --- | --- | --- | --- |
| `list_projects` | `projects:read` | None | List visible projects with optional search/status and pagination. |
| `get_project` | `projects:read` | None | Read one project with description, owner, counts and members. |
| `list_project_members` | `projects:read` | None | List members with project role and join date. |

### Sprints

| Tool | Scope | Side effect | Description |
| --- | --- | --- | --- |
| `list_sprints` | `projects:read` | None | List project sprints, optionally by status. |
| `get_sprint` | `projects:read` | None | Read sprint details and ticket counts. |
| `get_sprint_tasks` | `projects:read` | None | List/filter sprint tickets. |

### Tickets

| Tool | Scope | Side effect | Description |
| --- | --- | --- | --- |
| `search_tickets` | `tickets:read` | None | Search by text, project, status, type, priority, assignee, sprint or archive state. |
| `get_ticket` | `tickets:read` | None | Full ticket: description, criteria, labels, parent, children, relations. |
| `create_ticket` | `tickets:write` | Creates a ticket and activity entry | Create a project ticket. |
| `update_ticket` | `tickets:write` | Writes fields and activity entries | Update fields, assignee, sprint, labels or criteria. |
| `update_ticket_status` | `tickets:write` | Writes status and `status_changed` | Move the workflow status. |
| `assign_ticket` | `tickets:write` | Writes assignee and `assigned` | Assign or unassign. |
| `get_ticket_children` | `tickets:read` | None | Sub-tickets and child progress. |
| `create_subticket` | `tickets:write` | Creates a child and `sub_ticket_created` | Create work under a parent ticket. |
| `get_related_tickets` | `tickets:read` | None | Directional relations in both directions. |
| `link_tickets` | `tickets:write` | Writes a relation and activity on both tickets | Relate two tickets in the same project. |
| `get_ticket_activity` | `activity:read` | None | Paginated audit trail. |

### Comments

| Tool | Scope | Side effect | Description |
| --- | --- | --- | --- |
| `get_ticket_comments` | `comments:read` | None | Nested discussion tree. |
| `get_comment_thread` | `comments:read` | None | One thread root, focus comment and ancestor path. |
| `add_ticket_comment` | `comments:write` | Creates a comment and `comment_added` | Top-level Markdown comment. |
| `reply_to_comment` | `comments:write` | Creates a threaded reply | Reply under an existing comment (max depth 5). |
| `edit_comment` | `comments:write` | Writes body and `comment_edited` | Author or project manager only. |
| `delete_comment` | `comments:write` | Soft-deletes and `comment_deleted` | Author or project manager only. Destructive. |

### Attachments

| Tool | Scope | Side effect | Description |
| --- | --- | --- | --- |
| `list_ticket_attachments` | `tickets:read` | None | List attachment metadata and download URLs. |
| `upload_ticket_attachment` | `tickets:write` | Stores a private file and `attachment_uploaded` | Upload base64 content; max 10 MB, allow-listed types. |
| `get_ticket_attachment` | `tickets:read` | None | Metadata, plus optional inline base64 for files up to 512 KB. |

Ticket references accept either a human key (`PLAT-001`) or a numeric id (`42`).

---

## Tool examples

### `list_projects`

```json
{ "search": "platform", "status": "active", "page": 1, "limit": 10 }
```

```json
{
  "data": {
    "items": [
      {
        "id": 1,
        "name": "Platform Modernization",
        "key": "PLAT",
        "status": "active",
        "status_label": "Active",
        "open_tickets_count": 7
      }
    ],
    "meta": { "current_page": 1, "total": 1, "pages_fetched": 1, "returned": 1 }
  }
}
```

### `search_tickets`

```json
{
  "search": "rotation",
  "project_id": 1,
  "status": "in_progress",
  "priority": "high",
  "assignee": 3,
  "limit": 50
}
```

Returns `{ "data": { "items": [...], "meta": {...} } }`. Use `get_ticket` for full context.

### `get_ticket`

```json
{ "ticket": "PLAT-014" }
```

```json
{
  "data": {
    "id": 14,
    "key": "PLAT-014",
    "title": "Rotate keys without downtime",
    "status": "in_progress",
    "acceptance_criteria": ["Old key works for 24 hours", "New key is shown once"],
    "relations": [
      { "type": "blocks", "label": "Blocks", "direction": "out", "ticket": { "key": "PLAT-020" } }
    ]
  }
}
```

### `create_ticket`

```json
{
  "project_id": 1,
  "title": "Rotate keys without downtime",
  "description": "Support overlapping validity during rotation.",
  "type": "feature",
  "priority": "high",
  "assignee_id": 3,
  "acceptance_criteria": ["Old key works for 24 hours", "New key is shown once"],
  "labels": ["api", "security"]
}
```

### `update_ticket_status`

```json
{ "ticket": "PLAT-014", "status": "for_testing" }
```

### `reply_to_comment`

```json
{ "ticket": "PLAT-014", "parent_id": 12, "body": "Rotation is ready for review. Evidence: ..." }
```

### `upload_ticket_attachment`

```json
{
  "ticket": "PLAT-014",
  "filename": "spec.pdf",
  "mime_type": "application/pdf",
  "content_base64": "JVBERi0xLjQK..."
}
```

### `get_ticket_attachment`

```json
{ "ticket": "PLAT-014", "attachment_id": 9, "include_content": true }
```

Set `include_content` to `true` to inline base64; the default is metadata only. Files larger than 512 KB return metadata with `content_omitted: true`.

### Error result

```json
{
  "content": [
    {
      "type": "text",
      "text": "Permission denied (403): You do not have access to this ticket. Check the API key scopes and the key owner's project role."
    }
  ],
  "isError": true
}
```

---

## Resources

Resources are read-only Markdown documents. Templates are discoverable through `resources/templates/list`.

| Resource URI | Contents |
| --- | --- |
| `projecto://server/info` | Server usage and workflow guidance |
| `projecto://projects` | Visible project list |
| `projecto://projects/{projectId}` | Project description, owner, counts, members and sprints |
| `projecto://projects/{projectId}/guidelines` | Agent-facing workflow and engineering guidelines |
| `projecto://projects/{projectId}/sprints/{sprintId}` | Sprint details and its tickets |
| `projecto://tickets/{ticket}` | Full ticket dossier: fields, relations, children, description, criteria, discussion and recent activity |
| `projecto://tickets/{ticket}/acceptance-criteria` | Acceptance criteria only |
| `projecto://tickets/{ticket}/comments` | Threaded discussion only |
| `projecto://tickets/{ticket}/activity` | Activity history only |

The ticket dossier intentionally combines ticket, comments and activity into one read so an agent does not need repeated round trips.

---

## Prompts

| Prompt | Arguments | Purpose |
| --- | --- | --- |
| `analyze_ticket` | `ticket` | Summarize scope, ambiguities, risks and missing criteria. Read-only. |
| `implement_ticket` | `ticket` | Plan and implement with repository inspection, tests and evidence. |
| `review_ticket` | `ticket` | Review acceptance criteria, regressions, security and tests. |
| `prepare_for_testing` | `ticket` | Produce a QA plan, edge cases and evidence checklist. |
| `summarize_sprint` | `project_id`, `sprint_id` | Summarize progress, blockers and risk for a sprint. |

Prompts embed the relevant ticket or sprint context in the message so the model starts with the same information as the resources.

---

## Agent skills

`mcp-server/skills/` contains reusable `SKILL.md` workflows that become slash commands when installed in an agent:

| Command | Purpose | Writes |
| --- | --- | :-: |
| `/project-context` | Project brief: goals, people, sprints and risks. | No |
| `/analyze-ticket` | Ticket analysis: scope, ambiguities and criteria gaps. | No |
| `/implement-ticket` | Implement a ticket, run tests and report evidence. | Yes |
| `/review-ticket` | Review against criteria, tests and security. | Optional |
| `/prepare-for-testing` | QA plan, edge cases and evidence checklist. | Optional |
| `/summarize-sprint` | Sprint status, blockers and risk. | No |
| `/create-ticket` | Turn a request into a well-formed ticket. | Yes |
| `/triage-ticket` | Classify, prioritize, assign and link incoming work. | Yes |
| `/plan-sprint` | Move approved backlog work into an existing sprint. | Yes |
| `/link-dependencies` | Find and record directional ticket relations. | Yes |

The server also publishes the catalog through the MCP skills extension (`skills/list`, `skills/get`, `skills/read`). Claude Code v2.1.331+ can load MCP-served skills; other clients can install the folders directly.

```bash
# Claude Code, project scope
mkdir -p .claude/skills
for d in mcp-server/skills/*/; do cp -R "$d" .claude/skills/; done

# OpenCode, project scope
mkdir -p .opencode/skills
for d in mcp-server/skills/*/; do cp -R "$d" .opencode/skills/; done
```

Then invoke `/analyze-ticket PLAT-014`, `/implement-ticket PLAT-014`, and so on. OpenCode loads them with `@skill-id`.

See [`skills/README.md`](skills/README.md) for the full installation, catalog, conventions and authoring guide.

---

## Context efficiency

The server and skills are tuned to keep model context small:

- **Tool results are a single compact JSON text block.** The server no longer sends a duplicate `structuredContent` copy or pretty-printed whitespace.
- **Pagination metadata is pruned** to current page, last page, total, page size, fetched pages and returned count. Laravel's link arrays and paths are omitted.
- **List tools default to 10 results** (maximum 50) so an exploratory call does not dump an entire project.
- **Attachment content is opt-in.** `get_ticket_attachment` returns metadata by default; base64 is only included with `include_content: true` and is capped at 512 KB.
- **The ticket dossier is compact.** It includes at most three root comment threads, short bodies and five recent activity entries, with links to the full resources.
- **Tool titles and verbose field descriptions were removed.** Descriptions are one sentence; annotations still mark read-only and destructive tools.
- **Skills are progressively disclosed.** Agents see only the skill name and a short description until they invoke it; full instructions load on demand.
- **Skill bodies are concise.** Each workflow is under about 1 KB, with no duplicated reference material.

When you need more data, call the focused tool or resource explicitly, for example `get_ticket_comments`, `get_ticket_activity`, or `projecto://tickets/{ticket}/comments`.

---

## Security and audit logging

- **Authorization is enforced by the Laravel API.** Tool visibility never grants access; API key scopes and project roles decide.
- **Project isolation:** project-scoped keys cannot read or write another project. The API returns `404` rather than leaking existence.
- **Credentials:** `PROJECTO_API_KEY` is never put in tool output, audit records or logs. Error text is redacted for `pk_...` patterns.
- **Inbound MCP auth:** set `MCP_AUTH_TOKEN` and send `Authorization: Bearer <token>` to the MCP HTTP endpoint. This is separate from the Projecto key.
- **DNS-rebinding protection:** the HTTP transport validates `Host` and `Origin` headers. Bind to `127.0.0.1` locally, or set `MCP_ALLOWED_HOSTS` / `MCP_ALLOWED_ORIGINS` for a public deployment.
- **Acting agent recorded:** the outbound `User-Agent` includes `PROJECTO_AGENT_NAME`, and Projecto stores it in `api_request_logs`. Optional `PROJECTO_AGENT_ID` is sent as `X-Projecto-Agent-Id`.
- **Audit log:** every tool/resource/prompt invocation writes a JSON line with timestamp, agent, tool, target (ticket/project/comment), outcome, status and duration. Arguments and bodies are not logged.
- **Transport hygiene:** stdio protocol data stays on stdout; all logs go to stderr.

---

## Deployment

### Docker (recommended for HTTP)

```bash
cd mcp-server
cp .env.example .env
# Set PROJECTO_API_KEY and MCP_AUTH_TOKEN in .env
docker compose up -d --build
```

`MCP_AUTH_TOKEN` is required because the container binds `0.0.0.0`. The endpoint is `http://localhost:3333/mcp`; the health check is `http://localhost:3333/healthz`.

When Projecto runs in Docker on the same host, the default `PROJECTO_API_URL` is `http://host.docker.internal:8888/api/v1` (the compose file adds the Linux host-gateway mapping). If both containers share a Docker network, use the app service name instead, for example `http://app/api/v1`.

If you copied `.env.example`, leave `PROJECTO_API_URL` commented out for Docker, or set it to `http://host.docker.internal:8888/api/v1` explicitly. Inside a container, `localhost` points at the MCP container itself, not the Projecto host.

### Docker (stdio)

```bash
docker build -t projecto-mcp .
docker run -i --rm \
  -e PROJECTO_API_URL=http://host.docker.internal:8888/api/v1 \
  -e PROJECTO_API_KEY=pk_... \
  projecto-mcp
```

Docker clients that launch stdio servers should run the container with `-i` and attach the container's stdin/stdout to the MCP client.

### Reverse proxy and TLS

Terminate TLS at your proxy and forward to `127.0.0.1:3333`:

```nginx
server {
    listen 443 ssl;
    server_name mcp.example.com;

    location /mcp {
        proxy_pass http://127.0.0.1:3333;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_buffering off;
        proxy_read_timeout 3600s;
    }

    location /healthz {
        proxy_pass http://127.0.0.1:3333;
    }
}
```

Set:

```dotenv
MCP_HTTP_HOST=127.0.0.1
MCP_AUTH_TOKEN=<long-random-token>
MCP_ALLOWED_HOSTS=mcp.example.com
MCP_ALLOWED_ORIGINS=https://app.example.com
```

The MCP endpoint is stateless and can be scaled horizontally without sticky sessions. Publish the same `MCP_AUTH_TOKEN` to every replica; each replica talks to the same Projecto API.

### Health and logs

- `GET /healthz` returns `{ "status": "ok", "version": "1.0.0", "transport": "http" }`.
- Logs go to stderr. Set `MCP_AUDIT_LOG_PATH` to write JSON-lines audit records to a file (ensure the process user can write the path).
- The server handles `SIGINT` and `SIGTERM` by closing in-flight MCP exchanges and the HTTP listener.

---

## Troubleshooting

### `MCP_AUTH_TOKEN is required when the MCP HTTP transport binds beyond localhost`

This is intentional. The Docker compose file binds `0.0.0.0`, so the MCP endpoint must have a bearer token. Generate one and add it to `mcp-server/.env`:

```bash
cd mcp-server
cp .env.example .env   # if .env does not exist yet
npm run token          # prints a 64-character random token
# add: MCP_AUTH_TOKEN=<the printed token>
docker compose up -d --build
```

Then send `Authorization: Bearer <the same token>` from the MCP client. `MCP_AUTH_TOKEN` protects the MCP endpoint; `PROJECTO_API_KEY` authorizes calls to the Projecto API. They are separate credentials.

For a local-only, throwaway server you can set `MCP_ALLOW_INSECURE_HTTP=true`, but do not expose that endpoint beyond your machine.

### `PROJECTO_API_KEY is required for the stdio transport`

Set `PROJECTO_API_KEY` in `.env` or the process environment. Stdio has no HTTP request to carry a per-client key, so it always needs a configured key.

### Skills are missing from `/skills` or `skills/list`

- Confirm each skill folder contains `SKILL.md` and that its folder name matches the frontmatter `name`.
- Restart the MCP server after adding or editing a skill.
- In Claude Code, run `/reload-skills`; in OpenCode, config and skill changes reload automatically, or run `/reload`.
- Run `cd mcp-server && npm test` to load the catalog with `strict: true`.

---

## Testing

```bash
npm run typecheck
npm test
npm run build
```

The vitest suite covers:

- tool discovery and strict schemas
- read operations
- create/update/status/assign/link operations
- parent-child sub-ticket paths
- threaded comments and thread reconstruction
- attachment upload and inline retrieval
- permission, authentication and invalid-input failures
- API client auth headers, JSON serialization, validation normalization, 429 retry, pagination and timeout handling
- the real stdio transport via a spawned process
- the Streamable HTTP transport, including health, bearer-token enforcement and `tools/list`
- the agent-skill catalog, including strict loading, names, descriptions and server attachment

The Projecto application also has PHPUnit coverage for the API endpoints the server depends on, including the new comment and attachment routes.

---

## Laravel API extensions

The existing API already covered projects, sprints, tickets, relations, comments creation and activity. These endpoints were missing for the requested MCP tools and were added to the Laravel API (not mocked in the MCP server):

| Endpoint | Why |
| --- | --- |
| `GET /projects/{project}/members` | `list_project_members` needed project roles, not only user records |
| `PATCH /comments/{comment}` | `edit_comment` |
| `DELETE /comments/{comment}` | `delete_comment` |
| `GET /tickets/{ticket}/attachments` | `list_ticket_attachments` |
| `POST /tickets/{ticket}/attachments` | `upload_ticket_attachment` |
| `GET /tickets/{ticket}/attachments/{attachment}` | `get_ticket_attachment` metadata |
| `GET /tickets/{ticket}/attachments/{attachment}/download` | authenticated binary download |

No new API scopes were introduced: attachments use `tickets:read` / `tickets:write`, and comment mutations use `comments:write`. The application's `docs/API.md` was updated with these endpoints.

---

## Limitations

- Laravel paginates list endpoints at 25 records per page. MCP tools default to `limit: 10`, accept up to 50, and follow links up to `PROJECTO_MCP_MAX_PAGES` (default 10).
- Inline attachment content is limited to 512 KB to keep MCP responses practical. The upload limit remains 10 MB, and the HTTP request-body limit is 16 MiB.
- The ticket dossier resource includes at most three root comment threads (400 characters per body, two levels) and five recent activity entries. Use the focused comments and activity resources for the full history.
- Ticket dossier resources silently omit comments/activity when the key lacks `comments:read` or `activity:read`; use the focused resources or tools to see the authorization error explicitly.
- MCP prompts are reusable message templates. They do not execute repository changes themselves; the model uses the write tools and its coding environment.
- The server targets Projecto API v1. If the API version or response envelope changes, update `src/api/types.ts` and the affected tools.

---

## License

MIT
