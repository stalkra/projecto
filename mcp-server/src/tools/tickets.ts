import type { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod/v4';
import type { Activity, Ticket } from '../api/types.js';
import { executeTool, type ToolContext } from '../lib/result.js';
import { ticketPath, ticketTarget } from '../lib/paths.js';
import {
  acceptanceCriteriaSchema,
  assigneeFilterSchema,
  dueDateSchema,
  labelsSchema,
  limitSchema,
  pageSchema,
  projectIdSchema,
  relationTypeSchema,
  sprintFilterSchema,
  ticketPrioritySchema,
  ticketRefSchema,
  ticketStatusSchema,
  ticketTypeSchema
} from '../lib/schemas.js';

const nullableId = z.number().int().positive().nullable();

export function registerTicketTools(server: McpServer, ctx: ToolContext): void {
  server.registerTool(
    'search_tickets',
    {
      description:
        'Search tickets by text, status, type, priority, assignee or sprint. Read-only.',
      inputSchema: z.object({
        search: z.string().trim().max(200).optional(),
        project_id: projectIdSchema.optional(),
        status: ticketStatusSchema.optional(),
        type: ticketTypeSchema.optional(),
        priority: ticketPrioritySchema.optional(),
        assignee: assigneeFilterSchema.optional(),
        sprint: sprintFilterSchema.optional(),
        archived: z.boolean().default(false),
        page: pageSchema,
        limit: limitSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'search_tickets', args.project_id ? `project:${args.project_id}` : undefined, async () => {
        return ctx.client.paginate<Ticket>(
          '/tickets',
          {
            search: args.search,
            project_id: args.project_id,
            status: args.status,
            type: args.type,
            priority: args.priority,
            assignee: args.assignee,
            sprint: args.sprint,
            archived: args.archived ? 1 : undefined
          },
          { page: args.page, limit: args.limit }
        );
      })
  );

  server.registerTool(
    'get_ticket',
    {
      description:
        'Read a ticket with criteria, relations and children. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_ticket', ticketTarget(args.ticket), async () => {
        return ctx.client.get<Ticket>(ticketPath(args.ticket));
      })
  );

  server.registerTool(
    'create_ticket',
    {
      description:
        'Create a ticket. Put bug details in description. Writes ticket and activity.',
      inputSchema: z.object({
        project_id: projectIdSchema,
        title: z.string().trim().min(1).max(200),
        description: z.string().max(50_000).optional(),
        type: ticketTypeSchema.default('task'),
        priority: ticketPrioritySchema.default('medium'),
        status: ticketStatusSchema.optional(),
        assignee_id: z.number().int().positive().optional(),
        sprint_id: z.number().int().positive().optional(),
        due_date: dueDateSchema.optional(),
        estimate: z.number().min(0).max(9_999).optional(),
        acceptance_criteria: acceptanceCriteriaSchema.optional(),
        labels: labelsSchema.optional()
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'create_ticket', `project:${args.project_id}`, async () => {
        return ctx.client.post<Ticket>('/tickets', {
          project_id: args.project_id,
          title: args.title,
          description: args.description,
          type: args.type,
          priority: args.priority,
          status: args.status,
          assignee_id: args.assignee_id,
          sprint_id: args.sprint_id,
          due_date: args.due_date,
          estimate: args.estimate,
          acceptance_criteria: args.acceptance_criteria,
          labels: args.labels
        });
      })
  );

  server.registerTool(
    'update_ticket',
    {
      description:
        'Update ticket fields. Use null to clear optional fields. Writes changes and activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        title: z.string().trim().min(1).max(200).optional(),
        description: z.string().max(50_000).nullable().optional(),
        type: ticketTypeSchema.optional(),
        priority: ticketPrioritySchema.optional(),
        assignee_id: nullableId.optional(),
        sprint_id: nullableId.optional(),
        parent_id: nullableId.optional(),
        due_date: dueDateSchema.nullable().optional(),
        estimate: z.number().min(0).max(9_999).nullable().optional(),
        acceptance_criteria: acceptanceCriteriaSchema.optional(),
        labels: labelsSchema.optional()
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'update_ticket', ticketTarget(args.ticket), async () => {
        const body = {
          ...(args.title !== undefined ? { title: args.title } : {}),
          ...(args.description !== undefined ? { description: args.description } : {}),
          ...(args.type !== undefined ? { type: args.type } : {}),
          ...(args.priority !== undefined ? { priority: args.priority } : {}),
          ...(args.assignee_id !== undefined ? { assignee_id: args.assignee_id } : {}),
          ...(args.sprint_id !== undefined ? { sprint_id: args.sprint_id } : {}),
          ...(args.parent_id !== undefined ? { parent_id: args.parent_id } : {}),
          ...(args.due_date !== undefined ? { due_date: args.due_date } : {}),
          ...(args.estimate !== undefined ? { estimate: args.estimate } : {}),
          ...(args.acceptance_criteria !== undefined
            ? { acceptance_criteria: args.acceptance_criteria }
            : {}),
          ...(args.labels !== undefined ? { labels: args.labels } : {})
        };

        return ctx.client.patch<Ticket>(ticketPath(args.ticket), body);
      })
  );

  server.registerTool(
    'update_ticket_status',
    {
      description:
        'Move ticket status. Writes status and activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        status: ticketStatusSchema
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'update_ticket_status', ticketTarget(args.ticket), async () => {
        return ctx.client.patch<Ticket>(`${ticketPath(args.ticket)}/status`, {
          status: args.status
        });
      })
  );

  server.registerTool(
    'assign_ticket',
    {
      description:
        'Assign or unassign a ticket. Writes assignee and activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        assignee_id: nullableId
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'assign_ticket', ticketTarget(args.ticket), async () => {
        return ctx.client.patch<Ticket>(`${ticketPath(args.ticket)}/assignee`, {
          assignee_id: args.assignee_id
        });
      })
  );

  server.registerTool(
    'get_ticket_children',
    {
      description:
        'Read sub-tickets and progress. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_ticket_children', ticketTarget(args.ticket), async () => {
        const ticket = await ctx.client.get<Ticket>(ticketPath(args.ticket));

        return {
          ticket: { id: ticket.id, key: ticket.key, title: ticket.title },
          children: ticket.children ?? [],
          child_progress: ticket.child_progress ?? null
        };
      })
  );

  server.registerTool(
    'create_subticket',
    {
      description:
        'Create a child ticket. Writes ticket and parent activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        title: z.string().trim().min(1).max(200),
        description: z.string().max(50_000).optional(),
        type: ticketTypeSchema.default('task'),
        priority: ticketPrioritySchema.default('medium'),
        status: ticketStatusSchema.optional(),
        assignee_id: z.number().int().positive().optional(),
        sprint_id: z.number().int().positive().optional(),
        due_date: dueDateSchema.optional(),
        estimate: z.number().min(0).max(9_999).optional(),
        acceptance_criteria: acceptanceCriteriaSchema.optional(),
        labels: labelsSchema.optional()
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'create_subticket', ticketTarget(args.ticket), async () => {
        return ctx.client.post<Ticket>(`${ticketPath(args.ticket)}/sub-tickets`, {
          title: args.title,
          description: args.description,
          type: args.type,
          priority: args.priority,
          status: args.status,
          assignee_id: args.assignee_id,
          sprint_id: args.sprint_id,
          due_date: args.due_date,
          estimate: args.estimate,
          acceptance_criteria: args.acceptance_criteria,
          labels: args.labels
        });
      })
  );

  server.registerTool(
    'get_related_tickets',
    {
      description:
        'Read relations in both directions. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_related_tickets', ticketTarget(args.ticket), async () => {
        const ticket = await ctx.client.get<Ticket>(ticketPath(args.ticket));

        return {
          ticket: { id: ticket.id, key: ticket.key, title: ticket.title },
          relations: ticket.relations ?? []
        };
      })
  );

  server.registerTool(
    'link_tickets',
    {
      description:
        'Create a directional relation. Writes relation and activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        related_ticket: ticketRefSchema,
        type: relationTypeSchema
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'link_tickets', ticketTarget(args.ticket), async () => {
        const numeric = /^\d+$/.test(args.related_ticket);

        return ctx.client.post(`${ticketPath(args.ticket)}/relations`, {
          ...(numeric
            ? { related_ticket_id: Number(args.related_ticket) }
            : { related_ticket_key: args.related_ticket }),
          type: args.type
        });
      })
  );

  server.registerTool(
    'get_ticket_activity',
    {
      description:
        'Read ticket activity. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        page: pageSchema,
        limit: limitSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_ticket_activity', ticketTarget(args.ticket), async () => {
        return ctx.client.paginate<Activity>(
          `${ticketPath(args.ticket)}/activity`,
          {},
          { page: args.page, limit: args.limit }
        );
      })
  );
}
