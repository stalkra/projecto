import { appendFileSync } from 'node:fs';

export interface AuditEvent {
  ts: string;
  agent: string;
  tool: string;
  target?: string;
  outcome: 'ok' | 'error';
  status?: number;
  duration_ms: number;
  message?: string;
}

export interface AuditSink {
  log(event: AuditEvent): void;
}

const SECRET_PATTERN = /\bpk_[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\b/g;

export function redact(value: string): string {
  return value.replace(SECRET_PATTERN, 'pk_***.***');
}

export class AuditLogger implements AuditSink {
  constructor(private readonly path?: string) {}

  log(event: AuditEvent): void {
    const line = JSON.stringify({
      ...event,
      ...(event.target ? { target: redact(event.target) } : {}),
      ...(event.message ? { message: redact(event.message) } : {})
    });

    try {
      if (this.path) {
        appendFileSync(this.path, `${line}\n`, { encoding: 'utf8' });
      } else {
        process.stderr.write(`${line}\n`);
      }
    } catch {
      // Audit logging must never break a tool call.
    }
  }
}

export const silentAudit: AuditSink = {
  log: () => {
    // Intentionally empty.
  }
};
