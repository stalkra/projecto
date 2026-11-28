import type { McpServer } from '@modelcontextprotocol/server';
import * as z from 'zod/v4';
import type { Attachment } from '../api/types.js';
import { executeTool, type ToolContext } from '../lib/result.js';
import { attachmentPath, ticketPath, ticketTarget } from '../lib/paths.js';
import {
  attachmentIdSchema,
  base64Schema,
  filenameSchema,
  ticketRefSchema
} from '../lib/schemas.js';

const MAX_ATTACHMENT_BYTES = 10 * 1024 * 1024;
const MAX_INLINE_ATTACHMENT_BYTES = 512 * 1024;

function decodeBase64(input: string): Buffer {
  const withoutDataUrl = input.replace(/^data:[^,]+,/i, '');
  const clean = withoutDataUrl.replace(/\s+/g, '');

  if (
    clean.length === 0 ||
    clean.length % 4 === 1 ||
    !/^[A-Za-z0-9+/]*={0,2}$/.test(clean)
  ) {
    throw new Error('content_base64 is not valid base64.');
  }

  const padded = clean.padEnd(Math.ceil(clean.length / 4) * 4, '=');
  const buffer = Buffer.from(padded, 'base64');

  if (buffer.length === 0) {
    throw new Error('content_base64 decodes to an empty file.');
  }

  if (buffer.length > MAX_ATTACHMENT_BYTES) {
    throw new Error('Attachment exceeds the 10 MB Projecto limit.');
  }

  return buffer;
}

export function registerAttachmentTools(server: McpServer, ctx: ToolContext): void {
  server.registerTool(
    'list_ticket_attachments',
    {
      description:
        'List ticket attachments and download URLs. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'list_ticket_attachments', ticketTarget(args.ticket), async () => {
        const attachments = await ctx.client.get<Attachment[]>(`${ticketPath(args.ticket)}/attachments`);

        return {
          ticket: args.ticket,
          attachments
        };
      })
  );

  server.registerTool(
    'upload_ticket_attachment',
    {
      description:
        'Upload base64 file content. Writes attachment and activity. Max 10 MB.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        filename: filenameSchema,
        content_base64: base64Schema,
        mime_type: z
          .string()
          .trim()
          .max(120)
          .regex(/^[A-Za-z0-9.+-]+\/[A-Za-z0-9.+-]+$/, 'Use a MIME type such as application/pdf.')
          .optional()
          
      }),
      annotations: { readOnlyHint: false }
    },
    async (args) =>
      executeTool(ctx, 'upload_ticket_attachment', ticketTarget(args.ticket), async () => {
        const bytes = decodeBase64(args.content_base64);
        const form = new FormData();
        const blob = new Blob([new Uint8Array(bytes)], {
          type: args.mime_type ?? 'application/octet-stream'
        });

        form.append('file', blob, args.filename);

        return ctx.client.upload<Attachment>(`${ticketPath(args.ticket)}/attachments`, form);
      })
  );

  server.registerTool(
    'get_ticket_attachment',
    {
      description:
        'Read attachment metadata. Set include_content for <=512 KB base64. Read-only.',
      inputSchema: z.object({
        ticket: ticketRefSchema,
        attachment_id: attachmentIdSchema,
        include_content: z
          .boolean()
          .default(false)
          .describe('Include base64 content (max 512 KB).')
      }),
      annotations: { readOnlyHint: true }
    },
    async (args) =>
      executeTool(ctx, 'get_ticket_attachment', ticketTarget(args.ticket), async () => {
        const attachment = await ctx.client.get<Attachment>(
          attachmentPath(args.ticket, args.attachment_id)
        );

        if (!args.include_content) {
          return { ...attachment, content_omitted: true, reason: 'include_content was false' };
        }

        if (attachment.size > MAX_INLINE_ATTACHMENT_BYTES) {
          return {
            ...attachment,
            content_omitted: true,
            reason: 'File is larger than 512 KB; use download_url with the API key to fetch it.'
          };
        }

        const file = await ctx.client.download(
          `${attachmentPath(args.ticket, args.attachment_id)}/download`
        );

        return {
          ...attachment,
          content_base64: Buffer.from(file.data).toString('base64'),
          downloaded_content_type: file.contentType
        };
      })
  );
}
