import type { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod/v4';
import type { Sprint, Ticket } from './api/types.js';
import { formatError, runAudited, type ToolContext } from './lib/result.js';
import { formatSprint } from './lib/format.js';
import { projectIdSchema, sprintIdSchema, ticketRefSchema } from './lib/schemas.js';
import { ticketDossierForPrompt } from './resources.js';

function userMessage(text: string): {
  messages: Array<{ role: 'user'; content: { type: 'text'; text: string } }>;
} {
  return {
    messages: [
      {
        role: 'user',
        content: { type: 'text', text }
      }
    ]
  };
}

export function registerProjectoPrompts(server: McpServer, ctx: ToolContext): void {
  server.registerPrompt(
    'analyze_ticket',
    {
      title: 'Analyze ticket',
      description:
        "Analyze a ticket's scope, risks and criteria gaps.",
      argsSchema: z.object({
        ticket: ticketRefSchema
      })
    },
    async ({ ticket }) => {
      const dossier = await ticketDossierForPrompt(ctx, ticket);

      return userMessage(
        [
          'You are a senior software engineer analyzing a ticket in the Projecto project management system.',
          'Use the ticket dossier below as the source of truth. Do not invent missing requirements and do not call write tools.',
          '',
          'Produce:',
          '1. A concise summary of the requested outcome.',
          '2. The affected areas of the product and likely technical impact.',
          '3. Ambiguities, missing context and unanswered questions.',
          '4. Risks and dependencies, including linked tickets.',
          '5. A checklist of missing or weak acceptance criteria.',
          '6. Recommended next actions, without implementing anything yet.',
          '',
          '--- TICKET DOSSIER ---',
          dossier
        ].join('\n')
      );
    }
  );

  server.registerPrompt(
    'implement_ticket',
    {
      title: 'Implement ticket',
      description:
        'Plan and implement a ticket with tests and evidence.',
      argsSchema: z.object({
        ticket: ticketRefSchema
      })
    },
    async ({ ticket }) => {
      const dossier = await ticketDossierForPrompt(ctx, ticket);

      return userMessage(
        [
          'Implement the following Projecto ticket in the current repository.',
          '',
          'Working rules:',
          '- Read the acceptance criteria and treat them as the definition of done.',
          '- Inspect the existing code and conventions before changing anything.',
          '- Prefer the smallest coherent change; do not rewrite unrelated code.',
          '- Add or update focused tests for the behavior you change.',
          '- Run the narrowest relevant test suite and report the result.',
          '- Do not commit secrets or credentials.',
          '- When the work is ready, add a comment with the validation evidence.',
          '- Move the ticket with update_ticket_status only after the implementation and tests are complete.',
          '',
          'Start by producing a short plan, then implement it. If a requirement is ambiguous, ask before making a destructive change.',
          '',
          '--- TICKET DOSSIER ---',
          dossier
        ].join('\n')
      );
    }
  );

  server.registerPrompt(
    'review_ticket',
    {
      title: 'Review ticket',
      description:
        'Review a ticket for correctness, security and regressions.',
      argsSchema: z.object({
        ticket: ticketRefSchema
      })
    },
    async ({ ticket }) => {
      const dossier = await ticketDossierForPrompt(ctx, ticket);

      return userMessage(
        [
          'Review the implementation associated with this Projecto ticket.',
          'Do not modify code or ticket state during the review unless explicitly asked.',
          '',
          'Review checklist:',
          '- Does every acceptance criterion have observable evidence?',
          '- Are there regressions or broken edge cases?',
          '- Is authorization enforced, especially across projects?',
          '- Are inputs validated and errors handled?',
          '- Are tests meaningful and do they cover the changed behavior?',
          '- Are secrets, credentials or personal data exposed?',
          '- Is the change consistent with the repository conventions?',
          '- Is documentation or a migration needed?',
          '',
          'Report findings by severity, then list the checks that passed and any remaining risks.',
          '',
          '--- TICKET DOSSIER ---',
          dossier
        ].join('\n')
      );
    }
  );

  server.registerPrompt(
    'prepare_for_testing',
    {
      title: 'Prepare ticket for testing',
      description:
        'Create a QA plan with edge cases and evidence.',
      argsSchema: z.object({
        ticket: ticketRefSchema
      })
    },
    async ({ ticket }) => {
      const dossier = await ticketDossierForPrompt(ctx, ticket);

      return userMessage(
        [
          'Prepare a testing plan for this Projecto ticket.',
          '',
          'Produce:',
          '1. Preconditions, fixtures and required access.',
          '2. A numbered test case for each acceptance criterion.',
          '3. Edge cases, permissions and negative tests.',
          '4. Regression checks around related tickets and shared components.',
          '5. Evidence to capture (screenshots, logs, API responses).',
          '6. A clear pass/fail checklist suitable for a QA comment.',
          '',
          'Do not mark the ticket as tested or closed until the evidence exists.',
          '',
          '--- TICKET DOSSIER ---',
          dossier
        ].join('\n')
      );
    }
  );

  server.registerPrompt(
    'summarize_sprint',
    {
      title: 'Summarize sprint',
      description:
        'Summarize sprint progress, blockers and risk.',
      argsSchema: z.object({
        project_id: projectIdSchema,
        sprint_id: sprintIdSchema
      })
    },
    async ({ project_id, sprint_id }) => {
      try {
        const summary = await runAudited(ctx, 'prompt:summarize_sprint', `sprint:${sprint_id}`, async () => {
          const [sprint, tasks] = await Promise.all([
            ctx.client.get<Sprint>(`/projects/${project_id}/sprints/${sprint_id}`),
            ctx.client.paginate<Ticket>(
              `/projects/${project_id}/sprints/${sprint_id}/tickets`,
              {},
              { limit: 100 }
            )
          ]);

          return formatSprint(sprint, tasks.items);
        });

        return userMessage(
          [
            'Summarize the sprint below for a delivery stand-up.',
            '',
            'Include:',
            '- Overall status and completion signal.',
            '- Completed work and remaining work.',
            '- Blockers and tickets at risk.',
            '- Dependencies or relations that need attention.',
            '- A short recommended focus for the next working day.',
            '',
            'Do not modify tickets.',
            '',
            '--- SPRINT DATA ---',
            summary
          ].join('\n')
        );
      } catch (error) {
        throw new Error(formatError(error));
      }
    }
  );
}
