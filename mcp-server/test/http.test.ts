import { describe, expect, it } from 'vitest';
import { createServer as createNetServer } from 'node:net';
import type { AddressInfo } from 'node:net';
import { silentAudit } from '../src/audit.js';
import { loadConfig } from '../src/config.js';
import { startHttpServer } from '../src/http.js';

async function freePort(): Promise<number> {
  return new Promise((resolve, reject) => {
    const server = createNetServer();
    server.once('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const address = server.address() as AddressInfo;
      server.close(() => resolve(address.port));
    });
  });
}

describe('Streamable HTTP transport', () => {
  it('serves health, enforces the MCP token and lists tools', async () => {
    const port = await freePort();
    const config = loadConfig({
      MCP_TRANSPORT: 'http',
      MCP_HTTP_HOST: '127.0.0.1',
      MCP_HTTP_PORT: String(port),
      MCP_AUTH_TOKEN: 'test-token',
      PROJECTO_API_URL: 'http://127.0.0.1:1/api/v1',
      PROJECTO_API_KEY: 'pk_test.test',
      PROJECTO_AGENT_NAME: 'http-test'
    });

    const running = await startHttpServer(config, silentAudit);

    try {
      const health = await fetch(`http://127.0.0.1:${running.port}/healthz`);
      expect(health.status).toBe(200);
      expect(await health.json()).toMatchObject({ status: 'ok', transport: 'http' });

      const unauthorized = await fetch(`http://127.0.0.1:${running.port}/mcp`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json, text/event-stream'
        },
        body: JSON.stringify({ jsonrpc: '2.0', id: 1, method: 'tools/list' })
      });
      expect(unauthorized.status).toBe(401);

      const authorized = await fetch(`http://127.0.0.1:${running.port}/mcp`, {
        method: 'POST',
        headers: {
          Authorization: 'Bearer test-token',
          'Content-Type': 'application/json',
          Accept: 'application/json, text/event-stream'
        },
        body: JSON.stringify({ jsonrpc: '2.0', id: 2, method: 'tools/list' })
      });
      const body = await authorized.text();

      expect(authorized.status).toBe(200);
      expect(body).toContain('list_projects');
      expect(body).toContain('get_ticket');
    } finally {
      await running.close();
    }
  });
});
