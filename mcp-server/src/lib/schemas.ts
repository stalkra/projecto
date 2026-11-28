import * as z from 'zod/v4';

export const ticketRefSchema = z
  .string()
  .trim()
  .min(1)
  .max(64)
  .regex(
    /^(?:\d+|[A-Za-z0-9][A-Za-z0-9_-]*-\d+)$/,
    'Use a ticket key (PLAT-001) or numeric id.'
  )
  .describe('Ticket key or numeric id.');

export const projectIdSchema = z.number().int().positive().describe('Project id.');

export const sprintIdSchema = z.number().int().positive();

export const commentIdSchema = z.number().int().positive();

export const attachmentIdSchema = z.number().int().positive();

export const userIdSchema = z.number().int().positive();

export const pageSchema = z.number().int().min(1).max(10_000).default(1).describe('Page number.');

export const limitSchema = z
  .number()
  .int()
  .min(1)
  .max(50)
  .default(10)
  .describe('Max results (1-50).');

export const ticketTypeSchema = z.enum(['task', 'bug', 'feature', 'improvement', 'technical_debt']);

export const ticketPrioritySchema = z.enum(['low', 'medium', 'high', 'critical']);

export const ticketStatusSchema = z.enum(['todo', 'in_progress', 'for_testing', 'tested', 'closed']);

export const projectStatusSchema = z.enum(['active', 'on_hold', 'completed', 'archived']);

export const sprintStatusSchema = z.enum(['planned', 'active', 'completed', 'archived']);

export const relationTypeSchema = z.enum([
  'relates_to',
  'blocks',
  'is_blocked_by',
  'depends_on',
  'implements',
  'duplicates'
]);

export const assigneeFilterSchema = z
  .union([z.number().int().positive(), z.literal('unassigned')])
  .describe('User id or "unassigned".');

export const sprintFilterSchema = z
  .union([z.number().int().positive(), z.literal('backlog')])
  .describe('Sprint id or "backlog".');

export const acceptanceCriteriaSchema = z
  .array(z.string().trim().min(1).max(1_000))
  .max(50)
  .describe('Ordered acceptance criteria.');

export const labelsSchema = z
  .array(z.string().trim().min(1).max(50))
  .max(20)
  .describe('Label names.');

export const dueDateSchema = z
  .string()
  .regex(/^\d{4}-\d{2}-\d{2}$/, 'Use YYYY-MM-DD.')
  .describe('YYYY-MM-DD.');

export const nullableIdSchema = z.number().int().positive().nullable();

export const commentBodySchema = z.string().trim().min(1).max(10_000).describe('Markdown body.');

export const filenameSchema = z
  .string()
  .trim()
  .min(1)
  .max(200)
  .refine((value) => !value.includes('\0') && !/[\\/]/.test(value), 'Filename must not contain path separators.')
  .describe('File name with extension.');

export const base64Schema = z.string().min(1).max(14_000_000).describe('Base64 file content.');
