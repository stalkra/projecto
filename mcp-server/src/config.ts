export type TransportKind = 'stdio' | 'http';

export interface Config {
  apiUrl: string;
  apiKey?: string;
  transport: TransportKind;
  httpHost: string;
  httpPort: number;
  httpPath: string;
  authToken?: string;
  allowClientApiKey: boolean;
  allowInsecureHttp: boolean;
  agentName: string;
  agentId?: string;
  timeoutMs: number;
  maxRetries: number;
  maxPages: number;
  maxRequestBytes: number;
  allowedHosts: string[];
  allowedOrigins: string[];
  auditLogPath?: string;
}

function parseInteger(value: string | undefined, fallback: number, min: number, max: number, label: string): number {
  if (value === undefined || value.trim() === '') {
    return fallback;
  }

  const parsed = Number.parseInt(value, 10);

  if (!Number.isInteger(parsed) || parsed < min || parsed > max) {
    throw new Error(`${label} must be an integer between ${min} and ${max}.`);
  }

  return parsed;
}

function parseBoolean(value: string | undefined, fallback = false): boolean {
  if (value === undefined || value.trim() === '') {
    return fallback;
  }

  return ['1', 'true', 'yes', 'on'].includes(value.trim().toLowerCase());
}

function normalizeList(value: string | undefined, fallback: string[]): string[] {
  if (value === undefined || value.trim() === '') {
    return fallback;
  }

  return value
    .split(',')
    .map((item) => item.trim())
    .filter(Boolean);
}

function normalizeApiUrl(value: string | undefined): string {
  const raw = (value ?? 'http://localhost:8888/api/v1').trim();
  const url = new URL(raw);

  if (!['http:', 'https:'].includes(url.protocol)) {
    throw new Error('PROJECTO_API_URL must use http or https.');
  }

  return url.toString().replace(/\/+$/, '');
}

function headerSafe(value: string, fallback: string): string {
  const sanitized = value.replace(/[^A-Za-z0-9._ -]/g, '-').trim().slice(0, 64);

  return sanitized || fallback;
}

export function loadConfig(env: NodeJS.ProcessEnv = process.env): Config {
  const transportValue = (env.MCP_TRANSPORT ?? 'stdio').trim().toLowerCase();

  if (!['stdio', 'http'].includes(transportValue)) {
    throw new Error('MCP_TRANSPORT must be "stdio" or "http".');
  }

  const transport = transportValue as TransportKind;
  const allowClientApiKey = parseBoolean(env.PROJECTO_ALLOW_CLIENT_API_KEY);
  const apiKey = env.PROJECTO_API_KEY?.trim() || undefined;

  if (transport === 'stdio' && !apiKey) {
    throw new Error('PROJECTO_API_KEY is required for the stdio transport.');
  }

  const httpPath = (env.MCP_HTTP_PATH ?? '/mcp').trim();

  if (!httpPath.startsWith('/')) {
    throw new Error('MCP_HTTP_PATH must start with "/".');
  }

  const httpHost = (env.MCP_HTTP_HOST ?? '127.0.0.1').trim();
  const authToken = env.MCP_AUTH_TOKEN?.trim() || undefined;
  const allowInsecureHttp = parseBoolean(env.MCP_ALLOW_INSECURE_HTTP);
  const loopback = ['127.0.0.1', 'localhost', '::1', '[::1]'].includes(httpHost);

  if (transport === 'http' && !loopback && !authToken && !allowInsecureHttp) {
    throw new Error(
      'MCP_AUTH_TOKEN is required when the MCP HTTP transport binds beyond localhost. Generate one with: openssl rand -hex 32. Set MCP_AUTH_TOKEN, or set MCP_ALLOW_INSECURE_HTTP=true only for local-only use.'
    );
  }

  const agentName = headerSafe(env.PROJECTO_AGENT_NAME ?? 'projecto-mcp', 'projecto-mcp');
  const agentId = env.PROJECTO_AGENT_ID?.trim() || undefined;

  return {
    apiUrl: normalizeApiUrl(env.PROJECTO_API_URL),
    apiKey,
    transport,
    httpHost,
    httpPort: parseInteger(env.MCP_HTTP_PORT, 3333, 1, 65535, 'MCP_HTTP_PORT'),
    httpPath,
    authToken,
    allowClientApiKey,
    allowInsecureHttp,
    agentName,
    ...(agentId ? { agentId: headerSafe(agentId, 'agent') } : {}),
    timeoutMs: parseInteger(env.PROJECTO_API_TIMEOUT_MS, 15_000, 1_000, 120_000, 'PROJECTO_API_TIMEOUT_MS'),
    maxRetries: parseInteger(env.PROJECTO_API_MAX_RETRIES, 2, 0, 5, 'PROJECTO_API_MAX_RETRIES'),
    maxPages: parseInteger(env.PROJECTO_MCP_MAX_PAGES, 10, 1, 100, 'PROJECTO_MCP_MAX_PAGES'),
    maxRequestBytes: parseInteger(env.MCP_MAX_REQUEST_BYTES, 16_777_216, 65_536, 67_108_864, 'MCP_MAX_REQUEST_BYTES'),
    allowedHosts: normalizeList(env.MCP_ALLOWED_HOSTS, ['localhost', '127.0.0.1', '[::1]']),
    allowedOrigins: normalizeList(env.MCP_ALLOWED_ORIGINS, ['localhost', '127.0.0.1', '[::1]']),
    ...(env.MCP_AUDIT_LOG_PATH?.trim() ? { auditLogPath: env.MCP_AUDIT_LOG_PATH.trim() } : {}),
  };
}
