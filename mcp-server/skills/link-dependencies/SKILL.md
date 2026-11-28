---
name: link-dependencies
description: Find and record directional dependencies between Projecto tickets.
---

# Link dependencies

Use when delivery depends on another ticket or relations need review.

## Steps

1. `get_ticket` and `get_related_tickets`.
2. `get_ticket_children` and `get_ticket_comments` for implicit dependencies.
3. `search_tickets` for candidates in the same project.
4. `get_ticket` each candidate.
5. Choose direction: `blocks`, `is_blocked_by`, `depends_on`, `implements`, `duplicates`, `relates_to`.
6. Propose relations with rationale.
7. After approval, `link_tickets` once per pair.

## Output

Existing links, proposed links, duplicates and links created.

## Guardrails

Linking is a write. Both tickets must share a project. One relation per pair. Do not delete relations; no MCP delete tool is exposed. No secrets.
