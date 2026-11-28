import type { CallToolResult } from '@modelcontextprotocol/server';
import type { AuditSink } from '../audit.js';
import { redact } from '../audit.js';
import type { ProjectoApi } from '../api/client.js';
import { ProjectoApiError } from '../api/errors.js';

export interface ToolContext {
  client: ProjectoApi;
  audit: AuditSink;
  agentName: string;
}

export type ToolResult = CallToolResult;

export function successResult(data: unknown): ToolResult {
  return {
    content: [{ type: 'text', text: JSON.stringify({ data }) }]
  };
}

export function errorResult(message: string): ToolResult {
  return {
    content: [{ type: 'text', text: redact(message) }],
    isError: true
  };
}

export function formatError(error: unknown): string {
  return redact(formatErrorMessage(error));
}

function formatErrorMessage(error: unknown): string {
  if (error instanceof ProjectoApiError) {
    switch (error.status) {
      case 0:
        return `Network error: ${error.message}${error.details ? ` (${error.details})` : ''}`;
      case 401:
        return 'Authentication failed (401). The Projecto API key may be expired, revoked, or owned by an inactive user. Update PROJECTO_API_KEY or the client-supplied X-Projecto-Api-Key with a valid key.';
      case 403:
        return `Permission denied (403): ${error.message} Check the API key scopes and the key owner's project role.`;
      case 404:
        return `Not found (404): ${error.message} The resource may not exist or may be outside this key's project scope.`;
      case 422:
        return `Validation failed (422): ${error.details ?? error.message}`;
      case 429:
        return `Rate limited (429). Retry after ${error.retryAfterSeconds ?? 'a short'} seconds.`;
      default:
        return `Projecto API error (${error.status}): ${error.message}${error.details ? ` — ${error.details}` : ''}`;
    }
  }

  if (error instanceof Error) {
    return `Unexpected error: ${error.message}`;
  }

  return 'Unexpected error while talking to the Projecto API.';
}

export async function runAudited<T>(
  ctx: ToolContext,
  tool: string,
  target: string | undefined,
  fn: () => Promise<T> | T
): Promise<T> {
  const started = Date.now();

  try {
    const result = await fn();
    ctx.audit.log({
      ts: new Date().toISOString(),
      agent: ctx.agentName,
      tool,
      ...(target ? { target } : {}),
      outcome: 'ok',
      duration_ms: Date.now() - started
    });

    return result;
  } catch (error) {
    ctx.audit.log({
      ts: new Date().toISOString(),
      agent: ctx.agentName,
      tool,
      ...(target ? { target } : {}),
      outcome: 'error',
      ...(error instanceof ProjectoApiError ? { status: error.status } : {}),
      duration_ms: Date.now() - started,
      message: formatError(error)
    });

    throw error;
  }
}

export async function executeTool(
  ctx: ToolContext,
  tool: string,
  target: string | undefined,
  fn: () => Promise<unknown> | unknown
): Promise<ToolResult> {
  try {
    const data = await runAudited(ctx, tool, target, fn);

    return successResult(data);
  } catch (error) {
    return errorResult(formatError(error));
  }
}
