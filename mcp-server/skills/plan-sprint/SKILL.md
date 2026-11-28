---
name: plan-sprint
description: Plan an existing sprint from the backlog, priorities and capacity.
---

# Plan sprint

Use for sprint planning or re-planning. Requires an existing sprint; sprint creation is not exposed by the MCP tools.

## Steps

1. `get_project`, `list_project_members`, `list_sprints`.
2. `get_sprint` and `get_sprint_tasks`.
3. `search_tickets` with `sprint: "backlog"` for candidates.
4. Consider priority, estimates, labels, owners, relations and children.
5. `get_related_tickets` for candidate dependencies.
6. Propose selected tickets, capacity, sequencing and deferred work.
7. After approval, `update_ticket` with `sprint_id`.

## Output

Sprint scope, capacity, risks, deferrals and moves performed.

## Guardrails

Moving tickets is a write. Do not move without approval. Do not overload the sprint. If no sprint exists, report the limitation instead of inventing one.
