import type { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod/v4';
import type { Comment } from '../api/types.js';
import { ProjectoApiError } from '../api/errors.js';
import { executeTool, type ToolContext } from '../lib/result.js';
import { commentPath, ticketPath, ticketTarget } from '../lib/paths.js';
import { commentBodySchema, commentIdSchema, ticketRefSchema } from '../lib/schemas.js';

function findComment(comments: Comment[], id: number): Comment | undefined {
  for (const comment of comments) {
    if (comment.id === id) {
      return comment;
    }

    const nested = findComment(comment.replies ?? [], id);

    if (nested) {
      return nested;
    }
  }

  return undefined;
}

function findRoot(comments: Comment[], target: Comment): Comment | undefined {
  for (const comment of comments) {
    if (comment.id === target.id || findComment(comment.replies ?? [], target.id)) {
      return comment;
    }
  }

  return undefined;
}

function collectPath(comments: Comment[], targetId: number, trail: Comment[] = []): Comment[] | undefined {
  for (const comment of comments) {
    const nextTrail = [...trail, comment];

    if (comment.id === targetId) {
      return nextTrail;
    }

    const nested = collectPath(comment.replies ?? [], targetId, nextTrail);

    if (nested) {
      return nested;
    }
  }

  return undefined;
}

export function registerCommentTools(server: McpServer, ctx: ToolContext): void {
  server.registerTool(
    'get_ticket_comments',
    {
      description:
        "Read a ticket's nested discussion tree. Read-only.",
      inputSchema: z.object({
        ticket: ticketRefSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_ticket_comments', ticketTarget(args.ticket), async () => {
        const comments = await ctx.client.get<Comment[]>(`${ticketPath(args.ticket)}/comments`);

        return {
          ticket: args.ticket,
          comments
        };
      })
  );

  server.registerTool(
    'get_comment_thread',
    {
      description:
        'Read one comment thread with ancestors and replies. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        comment_id: commentIdSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_comment_thread', ticketTarget(args.ticket), async () => {
        const comments = await ctx.client.get<Comment[]>(`${ticketPath(args.ticket)}/comments`);
        const focus = findComment(comments, args.comment_id);
        const path = collectPath(comments, args.comment_id);

        if (!focus || !path) {
          throw new ProjectoApiError(404, `Comment #${args.comment_id} was not found on ticket ${args.ticket}.`);
        }

        const root = findRoot(comments, focus) ?? focus;

        return {
          ticket: args.ticket,
          root,
          focus,
          ancestor_path: path,
          thread: root
        };
      })
  );

  server.registerTool(
    'add_ticket_comment',
    {
      description:
        'Post a top-level comment. Writes comment and activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        body: commentBodySchema
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'add_ticket_comment', ticketTarget(args.ticket), async () => {
        return ctx.client.post<Comment>(`${ticketPath(args.ticket)}/comments`, {
          body: args.body
        });
      })
  );

  server.registerTool(
    'reply_to_comment',
    {
      description:
        'Reply under a comment. Writes reply and activity.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        parent_id: commentIdSchema,
        body: commentBodySchema
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'reply_to_comment', ticketTarget(args.ticket), async () => {
        return ctx.client.post<Comment>(`${ticketPath(args.ticket)}/comments`, {
          body: args.body,
          parent_id: args.parent_id
        });
      })
  );

  server.registerTool(
    'edit_comment',
    {
      description:
        'Edit a comment (author or manager). Writes body and activity.',
      inputSchema: z.object({
        comment_id: commentIdSchema,
        body: commentBodySchema
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'edit_comment', `comment:${args.comment_id}`, async () => {
        return ctx.client.patch<Comment>(commentPath(args.comment_id), {
          body: args.body
        });
      })
  );

  server.registerTool(
    'delete_comment',
    {
      description:
        'Delete a comment and its attachments. Destructive write.',
      inputSchema: z.object({
        comment_id: commentIdSchema
      }),
      annotations: { readOnlyHint: false, destructiveHint: true }
    },
    async (args) =>
      executeTool(ctx, 'delete_comment', `comment:${args.comment_id}`, async () => {
        await ctx.client.delete<void>(commentPath(args.comment_id));

        return { deleted: true, comment_id: args.comment_id };
      })
  );
}
