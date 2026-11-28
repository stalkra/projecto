---
name: create-ticket
description: Turn a request into a well-formed ticket with criteria and ownership.
---

# Create ticket

Use when asked to capture work in a Projecto project.

## Steps

1. `get_project` to confirm the project.
2. `list_project_members` before choosing an owner.
3. `search_tickets` with key terms to avoid duplicates.
4. Draft: title, context, acceptance criteria, type, priority, labels, assignee, sprint.
5. Show the draft unless immediate creation was requested.
6. `create_ticket`, or `create_subticket` with a parent.
7. `get_ticket` to verify the result.

## Output

Ticket key, fields set, assumptions and side effects.

## Guardrails

Creating a ticket is a write. Do not duplicate existing work. Do not invent criteria without labeling them. Do not assign non-members. No secrets or personal data.
