import { afterEach, describe, expect, it, vi } from 'vitest';
import { ProjectoApiClient } from '../src/api/client.js';
import { ProjectoApiError } from '../src/api/errors.js';
import { errorResult, formatError } from '../src/lib/result.js';

function json(body: unknown, status = 200, headers: Record<string, string> = {}): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers }
  });
}

function client(maxRetries = 0): ProjectoApiClient {
  return new ProjectoApiClient({
    baseUrl: 'http://api.test/api/v1',
    apiKey: 'pk_secret.super-secret',
    agentName: 'test-agent',
    agentId: 'agent-1',
    timeoutMs: 1_000,
    maxRetries,
    maxPages: 5
  });
}

afterEach(() => {
  vi.unstubAllGlobals();
  vi.restoreAllMocks();
});

describe('ProjectoApiClient', () => {
  it('adds bearer auth, agent identity and parses JSON', async () => {
    const fetchMock = vi.fn().mockResolvedValue(json({ data: [{ id: 1 }] }));
    vi.stubGlobal('fetch', fetchMock);

    const result = await client().get<Array<{ id: number }>>('/projects', { search: 'plat' });
    const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit];

    expect(result[0]?.id).toBe(1);
    expect(url).toBe('http://api.test/api/v1/projects?search=plat');
    expect((init.headers as Record<string, string>).Authorization).toBe('Bearer pk_secret.super-secret');
    expect((init.headers as Record<string, string>)['User-Agent']).toContain('projecto-mcp');
    expect((init.headers as Record<string, string>)['X-Projecto-Agent-Id']).toBe('agent-1');
  });

  it('serializes JSON bodies for writes', async () => {
    const fetchMock = vi.fn().mockResolvedValue(json({ id: 1 }));
    vi.stubGlobal('fetch', fetchMock);

    await client().post('/tickets', { title: 'Hello', priority: 'high' });
    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];

    expect(init.method).toBe('POST');
    expect((init.headers as Record<string, string>)['Content-Type']).toBe('application/json');
    expect(init.body).toBe(JSON.stringify({ title: 'Hello', priority: 'high' }));
  });

  it('normalizes 401 responses', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        json({ message: 'The API key is invalid.', errors: {} }, 401)
      )
    );

    await expect(client().get('/projects')).rejects.toMatchObject({
      status: 401,
      message: 'The API key is invalid.'
    });
  });

  it('normalizes validation details', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockResolvedValue(
        json(
          {
            message: 'The given data was invalid.',
            errors: { title: ['The title field is required.'] }
          },
          422
        )
      )
    );

    try {
      await client().post('/tickets', {});
      throw new Error('Expected a validation failure.');
    } catch (error) {
      expect(error).toBeInstanceOf(ProjectoApiError);
      expect((error as ProjectoApiError).status).toBe(422);
      expect((error as ProjectoApiError).details).toBe('title: The title field is required.');
    }
  });

  it('retries rate-limited requests using Retry-After', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(json({ message: 'Too many requests.' }, 429, { 'Retry-After': '0' }))
      .mockResolvedValueOnce(json({ data: [] }));
    vi.stubGlobal('fetch', fetchMock);

    const result = await client(1).get<unknown[]>('/projects');

    expect(result).toEqual([]);
    expect(fetchMock).toHaveBeenCalledTimes(2);
  });

  it('follows pagination links up to the requested limit', async () => {
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(
        json({
          data: [{ id: 1 }],
          links: { next: 'http://api.test/api/v1/tickets?page=2' },
          meta: { current_page: 1, last_page: 2, total: 2 }
        })
      )
      .mockResolvedValueOnce(
        json({
          data: [{ id: 2 }],
          links: { next: null },
          meta: { current_page: 2, last_page: 2, total: 2 }
        })
      );
    vi.stubGlobal('fetch', fetchMock);

    const result = await client().paginate<{ id: number }>('/tickets', {}, { limit: 2 });

    expect(result.items.map((item) => item.id)).toEqual([1, 2]);
    expect(result.meta.pages_fetched).toBe(2);
    expect(result.meta.returned).toBe(2);
  });

  it('sends multipart form data without overriding the boundary', async () => {
    const fetchMock = vi.fn().mockResolvedValue(json({ id: 9 }, 201));
    vi.stubGlobal('fetch', fetchMock);

    const form = new FormData();
    form.append('file', new Blob(['hello'], { type: 'text/plain' }), 'hello.txt');
    await client().upload('/tickets/PLAT-001/attachments', form);
    const [, init] = fetchMock.mock.calls[0] as [string, RequestInit];

    expect(init.body).toBe(form);
    expect((init.headers as Record<string, string>)['Content-Type']).toBeUndefined();
  });

  it('reports network timeouts with status 0', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn().mockRejectedValue(Object.assign(new Error('aborted'), { name: 'AbortError' }))
    );

    await expect(client(0).get('/projects')).rejects.toMatchObject({
      status: 0,
      message: expect.stringContaining('Could not reach')
    });
  });

  it('redacts API keys from surfaced errors', () => {
    const message = formatError(new ProjectoApiError(500, 'Failure for pk_abc.def'));
    const result = errorResult('Oops pk_abc.def');

    expect(message).not.toContain('pk_abc.def');
    expect(JSON.stringify(result.content)).not.toContain('pk_abc.def');
  });
});
