import { ResourceTemplate, type McpServer } from '@modelcontextprotocol/server';
import type { Activity, Comment, Project, ProjectMember, Sprint, Ticket } from './api/types.js';
import { formatError, runAudited, type ToolContext } from './lib/result.js';
import {
  formatAcceptanceCriteria,
  formatActivity,
  formatComments,
  formatGuidelines,
  formatProjectOverview,
  formatServerInfo,
  formatSprint,
  formatTicketDossier
} from './lib/format.js';
import { ticketPath } from './lib/paths.js';

function numericId(value: unknown, label: string): number {
  const raw = String(value);
  const parsed = Number.parseInt(raw, 10);

  if (!/^\d+$/.test(raw) || !Number.isInteger(parsed) || parsed <= 0) {
    throw new Error(`Invalid ${label} in resource URI.`);
  }

  return parsed;
}

function ticketReference(value: unknown): string {
  const raw = String(value).trim();

  if (!/^(?:\d+|[A-Za-z0-9][A-Za-z0-9_-]*-\d+)$/.test(raw)) {
    throw new Error('Invalid ticket reference in resource URI.');
  }

  return raw;
}

async function optional<T>(promise: Promise<T>): Promise<T | undefined> {
  try {
    return await promise;
  } catch {
    return undefined;
  }
}

async function readProject(ctx: ToolContext, projectId: number): Promise<{
  project: Project;
  members?: ProjectMember[];
  sprints?: Sprint[];
}> {
  const [project, members, sprints] = await Promise.all([
    ctx.client.get<Project>(`/projects/${projectId}`),
    optional(ctx.client.get<ProjectMember[]>(`/projects/${projectId}/members`)),
    optional(ctx.client.get<Sprint[]>(`/projects/${projectId}/sprints`))
  ]);

  return {
    project,
    ...(members ? { members } : {}),
    ...(sprints ? { sprints } : {})
  };
}

function compactComments(comments: Comment[], depth = 0): Comment[] {
  if (depth >= 2) {
    return [];
  }

  return comments.slice(0, 3).map((comment) => ({
    ...comment,
    body: comment.body.length > 400 ? `${comment.body.slice(0, 400)}…` : comment.body,
    replies: comment.replies ? compactComments(comment.replies, depth + 1) : []
  }));
}

async function readTicketDossier(ctx: ToolContext, ticket: string): Promise<string> {
  const [issue, comments, activity] = await Promise.all([
    ctx.client.get<Ticket>(ticketPath(ticket)),
    optional(ctx.client.get<Comment[]>(`${ticketPath(ticket)}/comments`)),
    optional(ctx.client.paginate<Activity>(`${ticketPath(ticket)}/activity`, {}, { limit: 5 }))
  ]);

  return formatTicketDossier(issue, comments ? compactComments(comments) : undefined, activity?.items);
}

async function readTicketComments(ctx: ToolContext, ticket: string): Promise<string> {
  const [issue, comments] = await Promise.all([
    ctx.client.get<Ticket>(ticketPath(ticket)),
    ctx.client.get<Comment[]>(`${ticketPath(ticket)}/comments`)
  ]);

  return formatComments(issue, comments);
}

async function readTicketActivity(ctx: ToolContext, ticket: string): Promise<string> {
  const [issue, activity] = await Promise.all([
    ctx.client.get<Ticket>(ticketPath(ticket)),
    ctx.client.paginate<Activity>(`${ticketPath(ticket)}/activity`, {}, { limit: 25 })
  ]);

  return formatActivity(issue, activity.items);
}

async function readTicketCriteria(ctx: ToolContext, ticket: string): Promise<string> {
  return formatAcceptanceCriteria(await ctx.client.get<Ticket>(ticketPath(ticket)));
}

async function readSprint(ctx: ToolContext, projectId: number, sprintId: number): Promise<string> {
  const [sprint, tasks] = await Promise.all([
    ctx.client.get<Sprint>(`/projects/${projectId}/sprints/${sprintId}`),
    ctx.client.paginate<Ticket>(
      `/projects/${projectId}/sprints/${sprintId}/tickets`,
      {},
      { limit: 50 }
    )
  ]);

  return formatSprint(sprint, tasks.items);
}

export function registerProjectoResources(server: McpServer, ctx: ToolContext): void {
  server.registerResource(
    'server-info',
    'projecto://server/info',
    {
      title: 'Projecto MCP server info',
      description: 'How to use Projecto MCP tools, resources and skills.',
      mimeType: 'text/markdown'
    },
    async (uri) => {
      await runAudited(ctx, 'resource:server-info', uri.href, async () => undefined);

      return {
        contents: [{ uri: uri.href, mimeType: 'text/markdown', text: formatServerInfo() }]
      };
    }
  );

  server.registerResource(
    'projects',
    'projecto://projects',
    {
      title: 'Visible projects',
      description: 'Visible projects.',
      mimeType: 'text/markdown'
    },
    async (uri) => {
      const text = await runAudited(ctx, 'resource:projects', uri.href, async () => {
        const projects = await ctx.client.paginate<Project>('/projects', {}, { limit: 100 });
        const lines = ['# Projects', ''];

        if (projects.items.length === 0) {
          lines.push('_No projects are visible to this API key._');
        } else {
          for (const project of projects.items) {
            lines.push(
              `- #${project.id} **${project.name}** (${project.key}) — ${project.status_label}`
                + (project.open_tickets_count !== undefined
                  ? ` · ${project.open_tickets_count} open tickets`
                  : '')
            );
          }
        }

        return lines.join('\n');
      });

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'project-overview',
    new ResourceTemplate('projecto://projects/{projectId}', { list: undefined }),
    {
      title: 'Project overview',
      description: 'Project description, members, counts and sprints.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const projectId = numericId(variables.projectId, 'project id');
      const text = await runAudited(ctx, 'resource:project-overview', uri.href, async () => {
        const { project, members, sprints } = await readProject(ctx, projectId);

        return formatProjectOverview(project, members, sprints);
      });

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'project-guidelines',
    new ResourceTemplate('projecto://projects/{projectId}/guidelines', { list: undefined }),
    {
      title: 'Project development guidelines',
      description: 'Agent workflow and engineering guidelines.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const projectId = numericId(variables.projectId, 'project id');
      const text = await runAudited(ctx, 'resource:project-guidelines', uri.href, async () => {
        const project = await ctx.client.get<Project>(`/projects/${projectId}`);

        return formatGuidelines(project);
      });

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'sprint-details',
    new ResourceTemplate('projecto://projects/{projectId}/sprints/{sprintId}', { list: undefined }),
    {
      title: 'Sprint details',
      description: 'Sprint metadata and tickets.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const projectId = numericId(variables.projectId, 'project id');
      const sprintId = numericId(variables.sprintId, 'sprint id');
      const text = await runAudited(ctx, 'resource:sprint-details', uri.href, async () =>
        readSprint(ctx, projectId, sprintId)
      );

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'ticket-details',
    new ResourceTemplate('projecto://tickets/{ticket}', { list: undefined }),
    {
      title: 'Ticket dossier',
      description:
        'Full ticket dossier.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const ticket = ticketReference(variables.ticket);
      const text = await runAudited(ctx, 'resource:ticket-details', uri.href, async () =>
        readTicketDossier(ctx, ticket)
      );

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'ticket-acceptance-criteria',
    new ResourceTemplate('projecto://tickets/{ticket}/acceptance-criteria', { list: undefined }),
    {
      title: 'Ticket acceptance criteria',
      description: 'Acceptance criteria.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const ticket = ticketReference(variables.ticket);
      const text = await runAudited(ctx, 'resource:ticket-acceptance-criteria', uri.href, async () =>
        readTicketCriteria(ctx, ticket)
      );

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'ticket-comments',
    new ResourceTemplate('projecto://tickets/{ticket}/comments', { list: undefined }),
    {
      title: 'Ticket comments',
      description: 'Threaded discussion.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const ticket = ticketReference(variables.ticket);
      const text = await runAudited(ctx, 'resource:ticket-comments', uri.href, async () =>
        readTicketComments(ctx, ticket)
      );

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );

  server.registerResource(
    'ticket-activity',
    new ResourceTemplate('projecto://tickets/{ticket}/activity', { list: undefined }),
    {
      title: 'Ticket activity',
      description: 'Activity history.',
      mimeType: 'text/markdown'
    },
    async (uri, variables) => {
      const ticket = ticketReference(variables.ticket);
      const text = await runAudited(ctx, 'resource:ticket-activity', uri.href, async () =>
        readTicketActivity(ctx, ticket)
      );

      return { contents: [{ uri: uri.href, mimeType: 'text/markdown', text }] };
    }
  );
}

export async function ticketDossierForPrompt(ctx: ToolContext, ticket: string): Promise<string> {
  try {
    return await runAudited(ctx, 'prompt:ticket-context', ticket, async () =>
      readTicketDossier(ctx, ticket)
    );
  } catch (error) {
    throw new Error(formatError(error));
  }
}
