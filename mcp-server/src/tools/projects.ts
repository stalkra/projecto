import type { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod/v4';
import type { Project, ProjectMember } from '../api/types.js';
import { executeTool, type ToolContext } from '../lib/result.js';
import { limitSchema, pageSchema, projectIdSchema, projectStatusSchema } from '../lib/schemas.js';

export function registerProjectTools(server: McpServer, ctx: ToolContext): void {
  server.registerTool(
    'list_projects',
    {
      description:
        'List visible projects to discover ids and keys. Read-only.',
      inputSchema: z.object({
        search: z.string().trim().max(120).optional(),
        status: projectStatusSchema.optional(),
        page: pageSchema,
        limit: limitSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'list_projects', undefined, async () => {
        const result = await ctx.client.paginate<Project>(
          '/projects',
          { search: args.search, status: args.status },
          { page: args.page, limit: args.limit }
        );

        return result;
      })
  );

  server.registerTool(
    'get_project',
    {
      description:
        'Read a project with owner, counts and members. Read-only.',
      inputSchema: z.object({
        project_id: projectIdSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_project', `project:${args.project_id}`, async () => {
        return ctx.client.get<Project>(`/projects/${args.project_id}`);
      })
  );

  server.registerTool(
    'list_project_members',
    {
      description:
        'List project members and roles. Read-only.',
      inputSchema: z.object({
        project_id: projectIdSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'list_project_members', `project:${args.project_id}`, async () => {
        const members = await ctx.client.get<ProjectMember[]>(`/projects/${args.project_id}/members`);

        return {
          project_id: args.project_id,
          members
        };
      })
  );
}
