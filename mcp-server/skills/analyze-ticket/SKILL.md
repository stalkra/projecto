---
name: analyze-ticket
description: Analyze a ticket for scope, ambiguities, dependencies and missing criteria.
---

# Analyze ticket

Use before implementation or when a ticket needs a second opinion. Read-only.

## Steps

1. `get_ticket` for fields, criteria, labels, parent, children and relations.
2. `get_ticket_comments` for decisions and prior review.
3. `get_ticket_activity` for recent changes.
4. `get_ticket_children` and `get_related_tickets` for dependencies.
5. Read `projecto://tickets/{ticket}` for the combined dossier.
6. If needed, `get_project` and `list_project_members`.

## Output

- Summary of the requested outcome.
- Impact and affected areas.
- Readiness and ambiguities.
- Missing or untestable acceptance criteria.
- Risks and dependencies.
- Recommended next actions.

## Guardrails

Do not modify the ticket. Label assumptions explicitly. Never expose credentials.
