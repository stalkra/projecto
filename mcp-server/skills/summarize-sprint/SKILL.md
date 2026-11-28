---
name: summarize-sprint
description: Summarize a sprint's progress, blockers, dependencies and risk.
---

# Summarize sprint

Use for stand-up, delivery review or sprint status. Read-only.

## Steps

1. `list_sprints` if the sprint id is unknown.
2. `get_sprint` and `get_sprint_tasks` (limit 50).
3. Group by status: todo, in_progress, for_testing, tested, closed.
4. For blocked, critical or stalled tickets: `get_ticket_comments` and `get_ticket_activity`.
5. `get_related_tickets` for suspected dependencies.
6. Read `projecto://projects/{project_id}/sprints/{sprint_id}`.

## Output

- Status: on track, at risk or blocked.
- Completed and in-progress work with owners.
- Testing queue.
- Blockers and dependencies.
- Recommended focus for the next day.

## Guardrails

Do not change status, owners, sprint or comments. Do not judge individuals. Never expose credentials.
