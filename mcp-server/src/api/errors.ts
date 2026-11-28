export class ProjectoApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly details?: string,
    public readonly retryAfterSeconds?: number
  ) {
    super(message);
    this.name = 'ProjectoApiError';
  }
}

export function isAbortError(error: unknown): boolean {
  return error instanceof Error && (error.name === 'AbortError' || error.message.includes('aborted'));
}

export function parseRetryAfter(value: string | null): number | undefined {
  if (!value) {
    return undefined;
  }

  const seconds = Number.parseInt(value, 10);

  if (Number.isInteger(seconds) && seconds >= 0) {
    return seconds;
  }

  const date = Date.parse(value);

  if (Number.isNaN(date)) {
    return undefined;
  }

  return Math.max(0, Math.ceil((date - Date.now()) / 1000));
}

export function flattenValidationErrors(errors: unknown): string | undefined {
  if (!errors || typeof errors !== 'object') {
    return undefined;
  }

  const parts: string[] = [];

  for (const [field, messages] of Object.entries(errors as Record<string, unknown>)) {
    if (Array.isArray(messages)) {
      parts.push(`${field}: ${messages.join(' ')}`);
    } else if (typeof messages === 'string') {
      parts.push(`${field}: ${messages}`);
    }
  }

  return parts.length > 0 ? parts.join('; ') : undefined;
}
