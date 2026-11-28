# Projecto agent skills

Reusable slash-command workflows for agents managing work through the Projecto MCP server.

These are standard `SKILL.md` skills: they work with Claude Code, OpenCode and any agent that supports the Agent Skills layout. The same folder is also served by the Projecto MCP server through the MCP skills extension (`skills/list`, `skills/get`, `skills/read`), so MCP clients that support skills can discover them without copying files.

## Skill catalog

| Slash command | Purpose | Writes to Projecto | Primary MCP tools |
| --- | --- | :-: | --- |
| `/project-context` | Build a project brief: goals, people, sprints and risks. | No | `list_projects`, `get_project`, `list_project_members`, `list_sprints`, `search_tickets` |
| `/analyze-ticket` | Assess a ticket's scope, ambiguities and missing criteria. | No | `get_ticket`, `get_ticket_comments`, `get_ticket_activity`, `get_ticket_children`, `get_related_tickets` |
| `/implement-ticket` | Implement a ticket, run tests and report evidence. | Yes | `get_ticket`, `create_subticket`, `link_tickets`, `add_ticket_comment`, `update_ticket_status` |
| `/review-ticket` | Review work against acceptance criteria, tests and security. | Optional comment | `get_ticket`, `get_ticket_comments`, `get_ticket_activity`, `add_ticket_comment` |
| `/prepare-for-testing` | Produce a QA plan with edge cases and evidence. | Optional comment | `get_ticket`, `get_ticket_comments`, `get_ticket_activity`, `add_ticket_comment` |
| `/summarize-sprint` | Summarize sprint progress, blockers and risk. | No | `get_sprint`, `get_sprint_tasks`, `get_ticket_comments`, `get_ticket_activity` |
| `/create-ticket` | Turn a request into a well-formed ticket. | Yes | `search_tickets`, `create_ticket`, `create_subticket`, `get_ticket` |
| `/triage-ticket` | Classify, prioritize, assign and link incoming work. | Yes | `get_ticket`, `update_ticket`, `update_ticket_status`, `assign_ticket`, `link_tickets`, `add_ticket_comment` |
| `/plan-sprint` | Select backlog work into an existing sprint. | Yes | `list_sprints`, `get_sprint_tasks`, `search_tickets`, `update_ticket` |
| `/link-dependencies` | Find and record directional ticket relations. | Yes | `get_related_tickets`, `search_tickets`, `link_tickets` |

Ticket arguments accept a human key such as `PLAT-014` or a numeric id.

## Install

### Claude Code

Project-scoped skills:

```bash
mkdir -p .claude/skills
for d in mcp-server/skills/*/; do
  cp -R "$d" .claude/skills/
done
```

Personal skills, available in every project:

```bash
mkdir -p ~/.claude/skills
for d in /absolute/path/to/projecto/mcp-server/skills/*/; do
  cp -R "$d" ~/.claude/skills/
done
```

Invoke with slash commands:

```text
/analyze-ticket PLAT-014
/implement-ticket PLAT-014
/summarize-sprint 1 4
```

Claude Code can also load skills from an MCP server (v2.1.331+). Connect the Projecto MCP server and its `mcp-server/skills` catalog is served automatically.

### OpenCode

Project-scoped skills:

```bash
mkdir -p .opencode/skills
for d in mcp-server/skills/*/; do
  cp -R "$d" .opencode/skills/
done
```

Global skills:

```bash
mkdir -p ~/.config/opencode/skills
for d in /absolute/path/to/projecto/mcp-server/skills/*/; do
  cp -R "$d" ~/.config/opencode/skills/
done
```

OpenCode discovers `.claude/skills` and `.agents/skills` too. Load a skill with `@skill-id`, for example `@analyze-ticket PLAT-014`.

### Other agents

Copy each skill folder into the agent's skills directory. The folder must contain `SKILL.md`; supporting files can live beside it.

Keep the folder name equal to the frontmatter `name`; this keeps slash-command names stable and satisfies the MCP skills catalog.

## How to use the skills

1. Connect the Projecto MCP server with a scoped API key.
2. Install the skill folders into your agent.
3. Invoke a skill by command, then provide the ticket/project arguments.
4. The skill tells the agent which MCP tools to call and in what order.
5. Read-only skills never write. Write skills state their side effects and ask for approval where appropriate.

Example:

```text
/analyze-ticket PLAT-014
/implement-ticket PLAT-014
/review-ticket PLAT-014
```

## Shared conventions

- Read the ticket dossier and acceptance criteria before changing work.
- Ticket references accept keys (`PLAT-001`) or numeric ids (`42`).
- Project ids are numeric and come from `list_projects`.
- Write operations go through the Projecto API; skills never access the database.
- Never print API keys, tokens or credentials.
- State side effects before writing, and do not close tickets unless the user asks.
- Use `link_tickets` for dependencies instead of duplicating context.
- Keep comments concise and evidence-based.

## Context efficiency

- Skills are progressively disclosed: agents see only the name and a one-sentence description until a skill is invoked.
- Each `SKILL.md` body is intentionally under about 1 KB.
- Skills use focused MCP tools and avoid loading full lists or attachment content unless needed.
- Read-only skills return summaries and point to the full resource URI when more detail is required.
- Prefer `/analyze-ticket` or `projecto://tickets/{ticket}` before requesting full comments or activity histories.

## Updating skills

- Local agent installs: edit the skill in `.claude/skills`, `.opencode/skills`, or the source `mcp-server/skills` and re-copy.
- Claude Code: run `/reload-skills` if a new skill does not appear.
- OpenCode: config and skills reload automatically; use `/reload` if needed.
- MCP-served skills: restart the MCP server, or call `skills.reload()` in a custom host; the catalog is rescanned at startup.

## Adding a skill

1. Create `mcp-server/skills/<kebab-case-name>/SKILL.md`.
2. Start the file with YAML frontmatter:

   ```yaml
   ---
   name: <kebab-case-name>
   description: What it does and when to use it.
   ---
   ```

3. Write concise, tool-aware instructions.
4. Keep supporting files inside the same folder, for example `references/` or `templates/`.
5. Run `npm test` from `mcp-server/`; the skills test loads the catalog with `strict: true`.
6. Restart the MCP server or reload the agent skills.

## Validation

The MCP server loads this folder with `loadSkills(..., { strict: true })`. Invalid skills stop startup with a clear error. The test suite also checks that every skill is discoverable:

```bash
cd mcp-server
npm test
```

## Security

- Skills contain instructions only; they do not embed credentials.
- Projecto authorization remains enforced by the API key scopes and project roles.
- The MCP server records tool calls in its audit log and sends an agent identity in the Projecto request `User-Agent`.
- Install skills from this repository only; review any third-party skill before use.
