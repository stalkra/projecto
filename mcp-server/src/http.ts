import { createHash, timingSafeEqual } from 'node:crypto';
import { createServer, type IncomingMessage, type ServerResponse } from 'node:http';
import { createMcpHandler } from '@modelcontextprotocol/server';
import type { SkillCatalog } from '@modelcontextprotocol/server/ext/skills';
import {
  hostHeaderValidation,
  localhostHostValidation,
  localhostOriginValidation,
  originValidation,
  toNodeHandler
} from '@modelcontextprotocol/node';
import type { AuditSink } from './audit.js';
import { ProjectoApiClient } from './api/client.js';
import type { Config } from './config.js';
import { log } from './log.js';
import { createProjectoServer } from './server.js';
import { VERSION } from './version.js';

function requestApiKey(config: Config, request?: Request): string | undefined {
  if (config.allowClientApiKey) {
    const headerKey = request?.headers.get('x-projecto-api-key')?.trim();

    if (headerKey) {
      return headerKey;
    }
  }

  return config.apiKey;
}

function hasValidMcpToken(config: Config, request: IncomingMessage): boolean {
  if (!config.authToken) {
    return true;
  }

  const header = request.headers.authorization;

  if (!header?.startsWith('Bearer ')) {
    return false;
  }

  const provided = createHash('sha256').update(header.slice(7)).digest();
  const expected = createHash('sha256').update(config.authToken).digest();

  return provided.length === expected.length && timingSafeEqual(provided, expected);
}

function writeJson(response: ServerResponse, status: number, body: Record<string, unknown>): void {
  const payload = JSON.stringify(body);

  response.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(payload),
    'Cache-Control': 'no-store'
  });
  response.end(payload);
}

function isLocalHost(config: Config): boolean {
  return ['127.0.0.1', 'localhost', '::1', '[::1]'].includes(config.httpHost);
}

export interface RunningHttpServer {
  close: () => Promise<void>;
  port: number;
}

export async function startHttpServer(
  config: Config,
  audit: AuditSink,
  skills?: SkillCatalog
): Promise<RunningHttpServer> {
  const handler = createMcpHandler(
    ({ requestInfo }) => {
      const apiKey = requestApiKey(config, requestInfo) as string;

      return createProjectoServer({
        client: new ProjectoApiClient({
          baseUrl: config.apiUrl,
          apiKey,
          agentName: config.agentName,
          ...(config.agentId ? { agentId: config.agentId } : {}),
          timeoutMs: config.timeoutMs,
          maxRetries: config.maxRetries,
          maxPages: config.maxPages
        }),
        audit,
        agentName: config.agentName,
        ...(skills ? { skills } : {})
      });
    },
    {
      maxRequestBodySize: config.maxRequestBytes,
      responseMode: 'auto',
      onerror: (error) => log(`MCP handler error: ${error.message}`)
    }
  );

  const nodeHandler = toNodeHandler(handler, {
    maxRequestBodySize: config.maxRequestBytes,
    onerror: (error) => log(`HTTP adapter error: ${error.message}`)
  });

  const validateHost = isLocalHost(config)
    ? localhostHostValidation()
    : hostHeaderValidation(config.allowedHosts);
  const validateOrigin = isLocalHost(config)
    ? localhostOriginValidation()
    : originValidation(config.allowedOrigins);

  const server = createServer((request, response) => {
    const url = new URL(request.url ?? '/', 'http://localhost');

    if (url.pathname === '/healthz') {
      writeJson(response, 200, {
        status: 'ok',
        name: 'projecto-mcp',
        version: VERSION,
        transport: 'http'
      });

      return;
    }

    if (url.pathname !== config.httpPath) {
      writeJson(response, 404, { error: 'Not found' });

      return;
    }

    if (!validateHost(request, response) || !validateOrigin(request, response)) {
      return;
    }

    if (!hasValidMcpToken(config, request)) {
      response.writeHead(401, {
        'Content-Type': 'application/json; charset=utf-8',
        'WWW-Authenticate': 'Bearer',
        'Cache-Control': 'no-store'
      });
      response.end(JSON.stringify({ error: 'Unauthorized' }));

      return;
    }

    const headerToken = config.allowClientApiKey
      ? request.headers['x-projecto-api-key']
      : undefined;
    const apiKey = (Array.isArray(headerToken) ? headerToken[0] : headerToken)?.trim() || config.apiKey;

    if (!apiKey) {
      writeJson(response, 401, {
        error:
          'No Projecto API key available. Set PROJECTO_API_KEY or enable PROJECTO_ALLOW_CLIENT_API_KEY and send X-Projecto-Api-Key.'
      });

      return;
    }

    void nodeHandler(request, response).catch((error: unknown) => {
      log(`Request failed: ${error instanceof Error ? error.message : 'unknown error'}`);

      if (!response.headersSent) {
        writeJson(response, 500, { error: 'Internal server error' });
      }
    });
  });

  await new Promise<void>((resolve, reject) => {
    server.once('error', reject);
    server.listen(config.httpPort, config.httpHost, () => {
      server.off('error', reject);
      resolve();
    });
  });

  const address = server.address();
  const port = typeof address === 'object' && address ? address.port : config.httpPort;

  return {
    port,
    close: async () => {
      await handler.close();
      await new Promise<void>((resolve) => server.close(() => resolve()));
    }
  };
}
