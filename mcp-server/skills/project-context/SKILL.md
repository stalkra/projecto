---
name: project-context
description: Build a concise project brief with members, sprints, open work and risks.
---

# Project context

Use at session start or when switching projects. Read-only.

## Steps

1. `list_projects` if the project id is unknown.
2. `get_project`, `list_project_members`, `list_sprints`.
3. `search_tickets` for `in_progress`, `for_testing` and `critical` work (limit 10 each).
4. Read `projecto://projects/{project_id}` and `projecto://projects/{project_id}/guidelines`.
5. If a focus ticket is given, call `get_ticket`.

## Output

- Goal and scope.
- Owner, manager, developers and QA.
- Current sprint and counts.
- Delivery picture and risks.
- Three recommended next actions.

## Guardrails

Read-only. Do not infer policy from code alone. Never expose credentials.
