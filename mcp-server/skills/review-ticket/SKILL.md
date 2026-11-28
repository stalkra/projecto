---
name: review-ticket
description: Review work against a ticket's criteria, tests, security and regressions.
---

# Review ticket

Use to review a branch, diff or implementation for a ticket. Read-only by default.

## Steps

1. `get_ticket` and read the acceptance criteria.
2. `get_ticket_comments` and `get_ticket_activity`.
3. `get_related_tickets` and `get_ticket_children` for scope.
4. Inspect the diff, tests and configuration.
5. Run focused checks when possible.
6. If asked to post the review, use `add_ticket_comment`.

## Checklist

- Criteria have observable evidence.
- Edge and failure paths are handled.
- Authorization and project isolation are intact.
- No secrets or personal data leak.
- Tests cover the changed behavior.
- Migrations and rollout risk are addressed.

## Output

Findings by severity: blocking, should fix, nice to have. Then passed checks and remaining risks.

## Guardrails

Do not change code or ticket state unless asked. Do not close or mark as tested. Never expose credentials.
