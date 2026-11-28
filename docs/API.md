# Projecto API v1

The Projecto API lets external agents and integrations read and update project work without a human session. Every request is authenticated with a scoped Bearer key and is subject to the same project permissions as the key's creator.

- Base URL: `{APP_URL}/api/v1`
- Content type: `application/json`
- Authentication: `Authorization: Bearer <api-key>`
- Versioning: the version lives in the path (`/api/v1`)

## Authentication

Generate a key in **Settings → API keys** (global) or **Project → API keys** (project scoped). The plaintext key is shown once; only a SHA-256 hash is stored.

```bash
curl -H "Authorization: Bearer pk_xxxxxxxxxx.xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" \
     -H "Accept: application/json" \
     http://localhost:8888/api/v1/projects
```

A key is rejected with `401 Unauthorized` when it is missing, malformed, expired or revoked, or when its owner is inactive. A key with an insufficient scope receives `403 Forbidden`.

### Scopes

| Scope | Allows |
| --- | --- |
| `projects:read` | List projects, project details, sprints and sprint tickets |
| `sprints:read` | Reserved for sprint-focused clients (sprint endpoints currently require `projects:read`) |
| `tickets:read` | List and read tickets |
| `tickets:write` | Create, update, assign, move, archive and relate tickets |
| `comments:read` | Read ticket discussions |
| `comments:write` | Post comments and replies |
| `activity:read` | Read ticket activity history |

### Project isolation

A key created for a single project can only see and modify that project. Requests for another project return `404 Not Found`, so the API never reveals whether the resource exists. Keys created without a project scope can access every project the creator can access.

### Rate limiting

Keys are limited to `PROJECTO_API_RATE_LIMIT` requests per minute (default `120`). Responses include the usual `X-RateLimit-*` headers, and exceeding the limit returns `429 Too Many Requests`.

## Response format

Collections are paginated and wrapped in `data`, with pagination metadata in `meta` and `links`.

```json
{
  "data": [
    { "id": 1, "key": "PLAT-001", "title": "Expose a scoped agent API" }
  ],
  "links": {
    "first": "http://localhost:8888/api/v1/tickets?page=1",
    "last": "http://localhost:8888/api/v1/tickets?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "http://localhost:8888/api/v1/tickets",
    "per_page": 25,
    "to": 1,
    "total": 1
  }
}
```

Errors always use the same envelope:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "title": ["The title field is required."]
  }
}
```

| Status | Meaning |
| --- | --- |
| `200` | Success |
| `201` | Resource created |
| `204` | Deleted, no body |
| `401` | Missing, invalid, expired or revoked key |
| `403` | Missing scope or project permission |
| `404` | Resource not found or outside the key's project scope |
| `422` | Validation failed |
| `429` | Rate limit exceeded |

## Endpoints

### Service information

`GET /api/v1/`

Returns the API name, version and authentication scheme.

### Projects

| Method | Path | Scope | Description |
| --- | --- | --- | --- |
| `GET` | `/projects` | `projects:read` | Paginated projects visible to the key |
| `GET` | `/projects/{project}` | `projects:read` | Project details, members and counts |
| `GET` | `/projects/{project}/members` | `projects:read` | Project members with project roles |
| `GET` | `/projects/{project}/sprints` | `projects:read` | Sprints for a project |
| `GET` | `/projects/{project}/sprints/{sprint}` | `projects:read` | Sprint details |
| `GET` | `/projects/{project}/sprints/{sprint}/tickets` | `projects:read` | Tickets in a sprint |
| `GET` | `/projects/{project}/tickets` | `projects:read` | Tickets in a project |

Project list filters: `search`, `status`, `page`. Results are paginated at 25 per page.

### Tickets

| Method | Path | Scope | Description |
| --- | --- | --- | --- |
| `GET` | `/tickets` | `tickets:read` | Paginated tickets across accessible projects |
| `GET` | `/tickets/{ticket}` | `tickets:read` | Ticket details, relations and counts |
| `POST` | `/tickets` | `tickets:write` | Create a ticket |
| `PATCH` | `/tickets/{ticket}` | `tickets:write` | Update ticket fields |
| `PATCH` | `/tickets/{ticket}/status` | `tickets:write` | Change status |
| `PATCH` | `/tickets/{ticket}/assignee` | `tickets:write` | Assign or unassign |
| `POST` | `/tickets/{ticket}/sub-tickets` | `tickets:write` | Create a sub-ticket |
| `POST` | `/tickets/{ticket}/relations` | `tickets:write` | Relate two tickets |
| `DELETE` | `/tickets/{ticket}/relations/{relation}` | `tickets:write` | Remove a relation |

`{ticket}` accepts either the human key (`PLAT-001`) or the numeric id.

Ticket list filters: `search`, `status`, `type`, `priority`, `assignee`, `sprint`, `project_id`, `archived`, `page`.

#### Create a ticket

```bash
curl -X POST http://localhost:8888/api/v1/tickets \
  -H "Authorization: Bearer $PROJECTO_KEY" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "project_id": 1,
    "title": "Rotate keys without downtime",
    "description": "Support overlapping key validity during rotation.",
    "type": "feature",
    "priority": "high",
    "status": "todo",
    "assignee_id": 4,
    "sprint_id": 2,
    "due_date": "2026-12-15",
    "estimate": 3,
    "acceptance_criteria": [
      "The old key keeps working for 24 hours.",
      "The new key is shown once."
    ],
    "labels": ["api", "security"]
  }'
```

The ticket key is generated from the project key and the next sequential number, e.g. `PLAT-014`.

#### Change status

```bash
curl -X PATCH http://localhost:8888/api/v1/tickets/PLAT-014/status \
  -H "Authorization: Bearer $PROJECTO_KEY" \
  -H "Content-Type: application/json" \
  -d '{"status": "in_progress"}'
```

Valid statuses: `todo`, `in_progress`, `for_testing`, `tested`, `closed`.

#### Assign

```bash
curl -X PATCH http://localhost:8888/api/v1/tickets/PLAT-014/assignee \
  -H "Authorization: Bearer $PROJECTO_KEY" \
  -H "Content-Type: application/json" \
  -d '{"assignee_id": 7}'
```

Send `{"assignee_id": null}` to unassign. The assignee must be an active project member.

#### Relate tickets

```bash
curl -X POST http://localhost:8888/api/v1/tickets/PLAT-014/relations \
  -H "Authorization: Bearer $PROJECTO_KEY" \
  -H "Content-Type: application/json" \
  -d '{"related_ticket_key": "PLAT-009", "type": "blocks"}'
```

Relation types: `relates_to`, `blocks`, `is_blocked_by`, `depends_on`, `implements`, `duplicates`. Both tickets must belong to the same project, and a pair can only have one relation.

### Comments

| Method | Path | Scope | Description |
| --- | --- | --- | --- |
| `GET` | `/tickets/{ticket}/comments` | `comments:read` | Threaded discussion |
| `POST` | `/tickets/{ticket}/comments` | `comments:write` | Post a comment or reply |
| `PATCH` | `/comments/{comment}` | `comments:write` | Edit a comment (author or project manager) |
| `DELETE` | `/comments/{comment}` | `comments:write` | Delete a comment (author or project manager) |

```bash
curl -X POST http://localhost:8888/api/v1/tickets/PLAT-014/comments \
  -H "Authorization: Bearer $PROJECTO_KEY" \
  -H "Content-Type: application/json" \
  -d '{"body": "Rotation is ready for review.", "parent_id": 12}'
```

Replies are nested under `replies` in the response. Threads are limited to five levels.

### Attachments

| Method | Path | Scope | Description |
| --- | --- | --- | --- |
| `GET` | `/tickets/{ticket}/attachments` | `tickets:read` | List attachments for a ticket |
| `GET` | `/tickets/{ticket}/attachments/{attachment}` | `tickets:read` | Attachment metadata and download URL |
| `GET` | `/tickets/{ticket}/attachments/{attachment}/download` | `tickets:read` | Download the file as a stream |
| `POST` | `/tickets/{ticket}/attachments` | `tickets:write` | Upload one attachment (`multipart/form-data`) |

```bash
curl -X POST http://localhost:8888/api/v1/tickets/PLAT-014/attachments \
  -H "Authorization: Bearer $PROJECTO_KEY" \
  -H "Accept: application/json" \
  -F "file=@./spec.pdf"
```

Uploads are limited to 10 MB and the same allow-list as the web UI (`jpg`, `jpeg`, `png`, `gif`, `webp`, `pdf`, `txt`, `md`, `csv`, `doc`, `docx`, `xls`, `xlsx`, `zip`). Files are stored privately and only served through the authenticated download endpoint.

### Activity

`GET /tickets/{ticket}/activity` (`activity:read`)

Returns the audit trail for a ticket: creation, field changes, status moves, assignments, relations, comments and attachments.

## Audit logging

Every authenticated API request is recorded with the key, acting user, method, path, status code, IP, user agent and (when relevant) ticket. Headers and request bodies are never stored.

## Security notes

- Keys are stored as SHA-256 hashes; plaintext is only shown once at creation or rotation.
- Rotating a key invalidates the previous secret immediately.
- Revoking a key blocks it immediately, including in-flight retries.
- Keys act as their creator, so project roles and membership are always enforced.
- Prefer project-scoped keys for agents that only need one project.
