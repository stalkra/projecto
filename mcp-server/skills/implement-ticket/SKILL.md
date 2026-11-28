---
name: implement-ticket
description: Implement a ticket, run focused tests and report evidence.
---

# Implement ticket

Use when asked to build or fix a specific ticket.

## Steps

1. `get_ticket` and read `projecto://tickets/{ticket}`.
2. `get_ticket_comments`, `get_related_tickets`, `get_ticket_children`.
3. Read `projecto://projects/{project_id}/guidelines`.
4. Inspect the repository and existing conventions.
5. Plan the smallest coherent change and the narrowest test suite.
6. Implement and add focused tests.
7. Run tests and record the exact result.
8. `add_ticket_comment` with summary and evidence.
9. `update_ticket_status` to `for_testing` when done.

Use `create_subticket` for independent units and `link_tickets` for discovered dependencies.

## Output

Changed files, test results, risks, and the ticket updates performed.

## Guardrails

Do not close the ticket or weaken criteria. Do not commit secrets. State write side effects. Ask before destructive changes.
