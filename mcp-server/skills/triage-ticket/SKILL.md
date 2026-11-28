---
name: triage-ticket
description: Triage a ticket's priority, ownership, duplicates and dependencies.
---

# Triage ticket

Use for new, unowned, duplicated or mis-prioritized work.

## Steps

1. `get_ticket`, `get_project`, `list_project_members`.
2. `get_ticket_comments` and `get_ticket_activity`.
3. `get_related_tickets` and `get_ticket_children`.
4. `search_tickets` for duplicates.
5. Decide type, priority, status, owner, labels and dependencies.
6. Propose changes; apply after approval with `update_ticket`, `update_ticket_status`, `assign_ticket`, `link_tickets`.
7. Optionally record the decision with `add_ticket_comment`.

## Output

Decision, evidence, changes applied and open questions.

## Guardrails

Writes are side effects. Do not close during triage. Link duplicates instead of deleting. No secrets or customer data.
