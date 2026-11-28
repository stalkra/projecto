---
name: prepare-for-testing
description: Turn a ticket into a QA plan with edge cases and evidence.
---

# Prepare for testing

Use when work is ready for QA or a test plan is requested.

## Steps

1. `get_ticket` for criteria and context.
2. `get_ticket_comments` and `get_ticket_activity`.
3. `get_related_tickets` and `get_ticket_children` for regression surface.
4. Read `projecto://tickets/{ticket}/acceptance-criteria`.
5. `list_project_members` if the QA owner is unknown.

## Output

- Preconditions and test data.
- One numbered case per acceptance criterion.
- Edge, permission and failure cases.
- Regression checks.
- Evidence to capture.
- Pass/fail checklist.

## Guardrails

Do not mark the ticket tested or closed. Do not claim results without evidence. Post only a plan unless asked to test. Never include credentials or real personal data.
