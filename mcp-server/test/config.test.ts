import { describe, expect, it } from 'vitest';
import { loadConfig } from '../src/config.js';

describe('loadConfig', () => {
  it('requires an API key for stdio', () => {
    expect(() => loadConfig({ MCP_TRANSPORT: 'stdio' })).toThrow(/PROJECTO_API_KEY/);
  });

  it('allows a loopback HTTP bind without an MCP token', () => {
    const config = loadConfig({
      MCP_TRANSPORT: 'http',
      MCP_HTTP_HOST: '127.0.0.1',
      PROJECTO_API_KEY: 'pk_test.test'
    });

    expect(config.httpHost).toBe('127.0.0.1');
    expect(config.authToken).toBeUndefined();
  });

  it('requires an MCP token for a non-loopback HTTP bind', () => {
    expect(() =>
      loadConfig({
        MCP_TRANSPORT: 'http',
        MCP_HTTP_HOST: '0.0.0.0',
        PROJECTO_API_KEY: 'pk_test.test'
      })
    ).toThrow(/MCP_AUTH_TOKEN/);
  });

  it('allows an explicit insecure non-loopback bind', () => {
    const config = loadConfig({
      MCP_TRANSPORT: 'http',
      MCP_HTTP_HOST: '0.0.0.0',
      MCP_ALLOW_INSECURE_HTTP: 'true',
      PROJECTO_API_KEY: 'pk_test.test'
    });

    expect(config.allowInsecureHttp).toBe(true);
  });
});
