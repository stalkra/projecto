import { afterEach, describe, expect, it } from 'vitest';
import { Client } from '@modelcontextprotocol/client';
import { StdioClientTransport } from '@modelcontextprotocol/client/stdio';

const clients: Client[] = [];

afterEach(async () => {
  while (clients.length > 0) {
    await clients.pop()?.close();
  }
});

describe('stdio transport', () => {
  it('starts the server and lists tools over stdio', async () => {
    const client = new Client(
      { name: 'stdio-test', version: '1.0.0' },
      { versionNegotiation: { mode: 'auto' } }
    );
    clients.push(client);

    const transport = new StdioClientTransport({
      command: process.execPath,
      args: ['--import', 'tsx', 'src/index.ts'],
      cwd: process.cwd(),
      env: {
        ...process.env,
        PROJECTO_API_URL: 'http://127.0.0.1:1/api/v1',
        PROJECTO_API_KEY: 'pk_stdio.test',
        MCP_TRANSPORT: 'stdio'
      },
      stderr: 'pipe'
    });

    await client.connect(transport);
    const { tools } = await client.listTools();

    expect(tools.some((tool) => tool.name === 'get_ticket')).toBe(true);
    expect(tools).toHaveLength(26);
  });
});
