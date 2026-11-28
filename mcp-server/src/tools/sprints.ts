import type { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod/v4';
import type { Sprint, Ticket } from '../api/types.js';
import { executeTool, type ToolContext } from '../lib/result.js';
import {
  assigneeFilterSchema,
  limitSchema,
  pageSchema,
  projectIdSchema,
  sprintIdSchema,
  sprintStatusSchema,
  ticketPrioritySchema,
  ticketStatusSchema,
  ticketTypeSchema
} from '../lib/schemas.js';

export function registerSprintTools(server: McpServer, ctx: ToolContext): void {
  server.registerTool(
    'list_sprints',
    {
      description:
        'List project sprints. Read-only.',
      inputSchema: z.object({
        project_id: projectIdSchema,
        status: sprintStatusSchema.optional(),
        include_archived: z.boolean().default(false)
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'list_sprints', `project:${args.project_id}`, async () => {
        const sprints = await ctx.client.get<Sprint[]>(`/projects/${args.project_id}/sprints`, {
          status: args.status,
          include_archived: args.include_archived ? 1 : undefined
        });

        return { project_id: args.project_id, sprints };
      })
  );

  server.registerTool(
    'get_sprint',
    {
      description:
        'Read one sprint and its counts. Read-only.',
      inputSchema: z.object({
        project_id: projectIdSchema,
        sprint_id: sprintIdSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_sprint', `sprint:${args.sprint_id}`, async () => {
        return ctx.client.get<Sprint>(`/projects/${args.project_id}/sprints/${args.sprint_id}`);
      })
  );

  server.registerTool(
    'get_sprint_tasks',
    {
      description:
        'List sprint tickets with filters. Read-only.',
      inputSchema: z.object({
        project_id: projectIdSchema,
        sprint_id: sprintIdSchema,
        search: z.string().trim().max(200).optional(),
        status: ticketStatusSchema.optional(),
        type: ticketTypeSchema.optional(),
        priority: ticketPrioritySchema.optional(),
        assignee: assigneeFilterSchema.optional(),
        page: pageSchema,
        limit: limitSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_sprint_tasks', `sprint:${args.sprint_id}`, async () => {
        const result = await ctx.client.paginate<Ticket>(
          `/projects/${args.project_id}/sprints/${args.sprint_id}/tickets`,
          {
            search: args.search,
            status: args.status,
            type: args.type,
            priority: args.priority,
            assignee: args.assignee
          },
          { page: args.page, limit: args.limit }
        );

        return result;
      })
  );
}
