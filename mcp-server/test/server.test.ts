import { afterEach, describe, expect, it } from 'vitest';
import { Client, StreamableHTTPClientTransport } from '@modelcontextprotocol/client';
import { createMcpHandler } from '@modelcontextprotocol/server';
import { createProjectoServer } from '../src/server.js';
import { ProjectoApiError } from '../src/api/errors.js';
import { silentAudit } from '../src/audit.js';
import { FakeApi, sampleComment, sampleTicket, type FakeCall, type FakeResponder } from './helpers/fake-api.js';


function toolData<T>(result: { content?: Array<{ type: string; text?: string }> }): T {
  const text = result.content?.find((block) => block.type === 'text')?.text;

  if (!text) {
    throw new Error('Tool result did not contain a text block.');
  }

  return JSON.parse(text).data as T;
}

const TOOL_NAMES = [
  'list_projects',
  'get_project',
  'list_project_members',
  'list_sprints',
  'get_sprint',
  'get_sprint_tasks',
  'search_tickets',
  'get_ticket',
  'create_ticket',
  'update_ticket',
  'update_ticket_status',
  'assign_ticket',
  'get_ticket_children',
  'create_subticket',
  'get_related_tickets',
  'link_tickets',
  'get_ticket_activity',
  'get_ticket_comments',
  'get_comment_thread',
  'add_ticket_comment',
  'reply_to_comment',
  'edit_comment',
  'delete_comment',
  'list_ticket_attachments',
  'upload_ticket_attachment',
  'get_ticket_attachment'
];

interface Harness {
  api: FakeApi;
  handler: ReturnType<typeof createMcpHandler>;
  client: Client;
}

const open: Harness[] = [];

async function harness(responder: FakeResponder): Promise<Harness> {
  const api = new FakeApi(responder);
  const handler = createMcpHandler(() =>
    createProjectoServer({ client: api, audit: silentAudit, agentName: 'test-agent' })
  );
  const transport = new StreamableHTTPClientTransport(new URL('http://test.local/mcp'), {
    fetch: (url, init) => handler.fetch(new Request(url, init))
  });
  const client = new Client(
    { name: 'test-harness', version: '1.0.0' },
    { versionNegotiation: { mode: 'auto' } }
  );

  await client.connect(transport);
  const entry = { api, handler, client };
  open.push(entry);

  return entry;
}

function jsonResponse(call: FakeCall): never {
  throw new Error(`Unexpected API call: ${call.method} ${call.path}`);
}

afterEach(async () => {
  while (open.length > 0) {
    const entry = open.pop();

    if (entry) {
      await entry.client.close();
      await entry.handler.close();
    }
  }
});

describe('MCP tool discovery', () => {
  it('advertises every requested tool', async () => {
    const { client } = await harness(jsonResponse);
    const { tools } = await client.listTools();

    expect(tools.map((tool) => tool.name).sort()).toEqual([...TOOL_NAMES].sort());
  });

  it('exposes strict input schemas and descriptions', async () => {
    const { client } = await harness(jsonResponse);
    const { tools } = await client.listTools();
    const create = tools.find((tool) => tool.name === 'create_ticket');
    const ticket = tools.find((tool) => tool.name === 'get_ticket');

    expect(create?.description).toContain('Writes');
    expect(create?.inputSchema).toMatchObject({
      type: 'object',
      required: expect.arrayContaining(['project_id', 'title'])
    });
    expect(ticket?.inputSchema).toMatchObject({
      type: 'object',
      required: ['ticket']
    });
  });
});

describe('read tools', () => {
  it('lists projects with pagination metadata', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/projects') {
        return {
          items: [{ id: 1, name: 'Platform', key: 'PLAT', status: 'active', status_label: 'Active' }],
          meta: { current_page: 1, total: 1, pages_fetched: 1, returned: 1 }
        };
      }

      return jsonResponse(call);
    });

    const result = await client.callTool({ name: 'list_projects', arguments: { limit: 10 } });

    expect(result.isError).toBeUndefined();
    expect(toolData<{ items: unknown[] }>(result).items).toHaveLength(1);
    expect(api.calls[0]).toMatchObject({ method: 'GET', path: '/projects' });
  });

  it('reads a ticket and its relations and children', async () => {
    const { client } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/tickets/PLAT-001') {
        return sampleTicket;
      }

      return jsonResponse(call);
    });

    const ticket = await client.callTool({ name: 'get_ticket', arguments: { ticket: 'PLAT-001' } });
    const children = await client.callTool({ name: 'get_ticket_children', arguments: { ticket: 'PLAT-001' } });
    const relations = await client.callTool({ name: 'get_related_tickets', arguments: { ticket: 'PLAT-001' } });

    expect(toolData<{ key: string }>(ticket).key).toBe('PLAT-001');
    expect(toolData<{ children: unknown[] }>(children).children).toHaveLength(1);
    expect(toolData<{ relations: unknown[] }>(relations).relations).toHaveLength(1);
  });

  it('lists project members and sprints with the expected endpoints', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/projects/1/members') {
        return [
          {
            id: 1,
            role: 'manager',
            role_label: 'Project Manager',
            joined_at: null,
            user: { id: 1, name: 'Admin 1', email: 'admin1@projecto.test', role: 'admin', role_label: 'Admin', title: null }
          }
        ];
      }

      if (call.method === 'GET' && call.path === '/projects/1/sprints') {
        return [
          {
            id: 2,
            project_id: 1,
            name: 'Sprint 1',
            description: null,
            status: 'active',
            status_label: 'Active',
            start_date: null,
            end_date: null,
            position: 0,
            archived_at: null
          }
        ];
      }

      return jsonResponse(call);
    });

    const members = await client.callTool({ name: 'list_project_members', arguments: { project_id: 1 } });
    const sprints = await client.callTool({ name: 'list_sprints', arguments: { project_id: 1 } });

    expect(toolData<{ members: unknown[] }>(members).members).toHaveLength(1);
    expect(toolData<{ sprints: unknown[] }>(sprints).sprints).toHaveLength(1);
    expect(api.calls.map((call) => call.path)).toEqual(['/projects/1/members', '/projects/1/sprints']);
  });
});

describe('write tools', () => {
  it('creates a ticket through the Laravel API contract', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'POST' && call.path === '/tickets') {
        return sampleTicket;
      }

      return jsonResponse(call);
    });

    const result = await client.callTool({
      name: 'create_ticket',
      arguments: {
        project_id: 1,
        title: 'Expose a scoped agent API',
        description: 'Build it',
        type: 'feature',
        priority: 'high',
        acceptance_criteria: ['Tools list all tickets'],
        labels: ['api']
      }
    });

    expect(result.isError).toBeUndefined();
    expect(api.calls[0]?.body).toMatchObject({
      project_id: 1,
      title: 'Expose a scoped agent API',
      type: 'feature',
      priority: 'high',
      acceptance_criteria: ['Tools list all tickets'],
      labels: ['api']
    });
  });

  it('creates a sub-ticket under the parent path', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'POST' && call.path === '/tickets/PLAT-001/sub-tickets') {
        return sampleTicket;
      }

      return jsonResponse(call);
    });

    await client.callTool({
      name: 'create_subticket',
      arguments: { ticket: 'PLAT-001', title: 'Write tests', priority: 'high' }
    });

    expect(api.calls[0]).toMatchObject({
      method: 'POST',
      path: '/tickets/PLAT-001/sub-tickets',
      body: { title: 'Write tests', priority: 'high' }
    });
  });

  it('moves a ticket status and assigns it', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'PATCH') {
        return sampleTicket;
      }

      return jsonResponse(call);
    });

    await client.callTool({
      name: 'update_ticket_status',
      arguments: { ticket: 'PLAT-001', status: 'for_testing' }
    });
    await client.callTool({
      name: 'assign_ticket',
      arguments: { ticket: 'PLAT-001', assignee_id: 2 }
    });

    expect(api.calls[0]).toMatchObject({
      method: 'PATCH',
      path: '/tickets/PLAT-001/status',
      body: { status: 'for_testing' }
    });
    expect(api.calls[1]).toMatchObject({
      method: 'PATCH',
      path: '/tickets/PLAT-001/assignee',
      body: { assignee_id: 2 }
    });
  });

  it('links tickets using a key or numeric id appropriately', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'POST' && call.path === '/tickets/PLAT-001/relations') {
        return { id: 5 };
      }

      return jsonResponse(call);
    });

    await client.callTool({
      name: 'link_tickets',
      arguments: { ticket: 'PLAT-001', related_ticket: 'PLAT-002', type: 'blocks' }
    });
    await client.callTool({
      name: 'link_tickets',
      arguments: { ticket: 'PLAT-001', related_ticket: '12', type: 'relates_to' }
    });

    expect(api.calls[0]?.body).toMatchObject({ related_ticket_key: 'PLAT-002', type: 'blocks' });
    expect(api.calls[1]?.body).toMatchObject({ related_ticket_id: 12, type: 'relates_to' });
  });
});

describe('comment tools', () => {
  it('preserves parent-child relationships and returns a thread', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/comments') {
        return [sampleComment];
      }

      if (call.method === 'POST' && call.path === '/tickets/PLAT-001/comments') {
        return sampleComment.replies[0];
      }

      return jsonResponse(call);
    });

    const reply = await client.callTool({
      name: 'reply_to_comment',
      arguments: { ticket: 'PLAT-001', parent_id: 1, body: 'Nested reply' }
    });
    const thread = await client.callTool({
      name: 'get_comment_thread',
      arguments: { ticket: 'PLAT-001', comment_id: 2 }
    });

    expect(api.calls[0]?.body).toMatchObject({ parent_id: 1, body: 'Nested reply' });
    expect(reply.isError).toBeUndefined();
    const data = toolData<{ root: { id: number }; focus: { id: number }; ancestor_path: unknown[] }>(thread);
    expect(data.root.id).toBe(1);
    expect(data.focus.id).toBe(2);
    expect(data.ancestor_path).toHaveLength(2);
  });

  it('edits and deletes comments through their dedicated endpoints', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'PATCH' && call.path === '/comments/2') {
        return { ...sampleComment.replies[0], body: 'Edited' };
      }

      if (call.method === 'DELETE' && call.path === '/comments/2') {
        return undefined;
      }

      return jsonResponse(call);
    });

    await client.callTool({ name: 'edit_comment', arguments: { comment_id: 2, body: 'Edited' } });
    await client.callTool({ name: 'delete_comment', arguments: { comment_id: 2 } });

    expect(api.calls[0]).toMatchObject({ method: 'PATCH', path: '/comments/2', body: { body: 'Edited' } });
    expect(api.calls[1]).toMatchObject({ method: 'DELETE', path: '/comments/2' });
  });
});

describe('attachment tools', () => {
  it('uploads base64 content as multipart form data', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'POST' && call.path === '/tickets/PLAT-001/attachments') {
        return { id: 9, ticket_id: 10, original_name: 'hello.txt', mime_type: 'text/plain', size: 5, human_size: '5 B', download_url: 'http://localhost:8888/api/v1/x', comment_id: null };
      }

      return jsonResponse(call);
    });

    const result = await client.callTool({
      name: 'upload_ticket_attachment',
      arguments: {
        ticket: 'PLAT-001',
        filename: 'hello.txt',
        content_base64: Buffer.from('hello').toString('base64'),
        mime_type: 'text/plain'
      }
    });

    expect(result.isError).toBeUndefined();
    const file = api.calls[0]?.form?.get('file');
    expect(file).toBeInstanceOf(Blob);
    expect((file as File).name).toBe('hello.txt');
    expect((file as File).size).toBe(5);
  });

  it('returns metadata and base64 content for small attachments', async () => {
    const { client } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/attachments/9') {
        return { id: 9, ticket_id: 10, original_name: 'hello.txt', mime_type: 'text/plain', size: 5, human_size: '5 B', download_url: 'http://localhost:8888/api/v1/x', comment_id: null };
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/attachments/9/download') {
        return { data: new Uint8Array(Buffer.from('hello')), contentType: 'text/plain' };
      }

      return jsonResponse(call);
    });

    const result = await client.callTool({
      name: 'get_ticket_attachment',
      arguments: { ticket: 'PLAT-001', attachment_id: 9, include_content: true }
    });

    const data = toolData<{ content_base64: string }>(result);
    expect(Buffer.from(data.content_base64, 'base64').toString()).toBe('hello');
  });

  it('omits attachment content by default to save context', async () => {
    const { client, api } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/attachments/9') {
        return { id: 9, ticket_id: 10, original_name: 'hello.txt', mime_type: 'text/plain', size: 5, human_size: '5 B', download_url: 'http://localhost:8888/api/v1/x', comment_id: null };
      }

      return jsonResponse(call);
    });

    const result = await client.callTool({
      name: 'get_ticket_attachment',
      arguments: { ticket: 'PLAT-001', attachment_id: 9 }
    });
    const data = toolData<{ content_omitted: boolean }>(result);

    expect(data.content_omitted).toBe(true);
    expect(api.calls).toHaveLength(1);
  });
});

describe('security and errors', () => {
  it('normalizes permission failures', async () => {
    const { client } = await harness(() => {
      throw new ProjectoApiError(403, 'You do not have access to this ticket.');
    });

    const result = await client.callTool({ name: 'get_ticket', arguments: { ticket: 'PLAT-001' } });

    expect(result.isError).toBe(true);
    expect(JSON.stringify(result.content)).toContain('Permission denied (403)');
  });

  it('turns authentication failures into actionable errors without leaking the key', async () => {
    const { client } = await harness(() => {
      throw new ProjectoApiError(401, 'Rejected key pk_supersecret.abcdef');
    });

    const result = await client.callTool({ name: 'get_ticket', arguments: { ticket: 'PLAT-001' } });
    const text = JSON.stringify(result.content);

    expect(result.isError).toBe(true);
    expect(text).toContain('Authentication failed (401)');
    expect(text).not.toContain('pk_supersecret.abcdef');
  });

  it('rejects invalid arguments before calling the API', async () => {
    const { client, api } = await harness(jsonResponse);
    const result = await client.callTool({ name: 'create_ticket', arguments: { project_id: 1 } });

    expect(result.isError).toBe(true);
    expect(JSON.stringify(result.content)).toContain('Input validation error');
    expect(api.calls).toHaveLength(0);
  });

  it('rejects invalid ticket identifiers at the schema boundary', async () => {
    const { client, api } = await harness(jsonResponse);
    const result = await client.callTool({ name: 'get_ticket', arguments: { ticket: '../etc/passwd' } });

    expect(result.isError).toBe(true);
    expect(api.calls).toHaveLength(0);
  });
});

describe('resources and prompts', () => {
  it('exposes resource templates for projects, sprints and tickets', async () => {
    const { client } = await harness(jsonResponse);
    const { resourceTemplates } = await client.listResourceTemplates();
    const uris = resourceTemplates.map((template) => template.uriTemplate);

    expect(uris).toContain('projecto://projects/{projectId}');
    expect(uris).toContain('projecto://projects/{projectId}/guidelines');
    expect(uris).toContain('projecto://projects/{projectId}/sprints/{sprintId}');
    expect(uris).toContain('projecto://tickets/{ticket}');
    expect(uris).toContain('projecto://tickets/{ticket}/acceptance-criteria');
    expect(uris).toContain('projecto://tickets/{ticket}/comments');
    expect(uris).toContain('projecto://tickets/{ticket}/activity');
  });

  it('reads a ticket dossier without separate resource calls', async () => {
    const { client } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/tickets/PLAT-001') {
        return sampleTicket;
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/comments') {
        return [sampleComment];
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/activity') {
        return { items: [], meta: { total: 0, pages_fetched: 1, returned: 0 } };
      }

      return jsonResponse(call);
    });

    const resource = await client.readResource({ uri: 'projecto://tickets/PLAT-001' });
    const text = (resource.contents[0] as { text: string }).text;

    expect(text).toContain('# PLAT-001');
    expect(text).toContain('Acceptance criteria');
    expect(text).toContain('Tools list all tickets');
    expect(text).toContain('Root comment');
  });

  it('reads project, guideline, sprint, criteria, comments and activity resources', async () => {
    const project = {
      id: 1,
      name: 'Platform',
      key: 'PLAT',
      description: 'Platform work',
      status: 'active',
      status_label: 'Active',
      start_date: null,
      target_date: null,
      tickets_count: 2,
      open_tickets_count: 1,
      members_count: 1,
      archived_at: null
    };
    const member = {
      id: 1,
      role: 'manager',
      role_label: 'Project Manager',
      joined_at: null,
      user: { id: 1, name: 'Admin 1', email: 'admin1@projecto.test', role: 'admin', role_label: 'Admin', title: null }
    };
    const sprint = {
      id: 2,
      project_id: 1,
      name: 'Sprint 1',
      description: 'Sprint description',
      status: 'active',
      status_label: 'Active',
      start_date: null,
      end_date: null,
      position: 0,
      tickets_count: 1,
      closed_count: 0,
      archived_at: null
    };
    const activity = {
      id: 1,
      action: 'status_changed',
      label: 'Status changed',
      field: 'status',
      old_value: 'todo',
      new_value: 'in_progress',
      actor: member.user,
      created_at: '2026-11-28T10:00:00+00:00'
    };

    const { client } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/projects/1') {
        return project;
      }

      if (call.method === 'GET' && call.path === '/projects/1/members') {
        return [member];
      }

      if (call.method === 'GET' && call.path === '/projects/1/sprints') {
        return [sprint];
      }

      if (call.method === 'GET' && call.path === '/projects/1/sprints/2') {
        return sprint;
      }

      if (call.method === 'GET' && call.path === '/projects/1/sprints/2/tickets') {
        return { items: [sampleTicket], meta: { total: 1, pages_fetched: 1, returned: 1 } };
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001') {
        return sampleTicket;
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/comments') {
        return [sampleComment];
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/activity') {
        return { items: [activity], meta: { total: 1, pages_fetched: 1, returned: 1 } };
      }

      return jsonResponse(call);
    });

    const overview = await client.readResource({ uri: 'projecto://projects/1' });
    const guidelines = await client.readResource({ uri: 'projecto://projects/1/guidelines' });
    const sprintResource = await client.readResource({ uri: 'projecto://projects/1/sprints/2' });
    const criteria = await client.readResource({ uri: 'projecto://tickets/PLAT-001/acceptance-criteria' });
    const comments = await client.readResource({ uri: 'projecto://tickets/PLAT-001/comments' });
    const activityResource = await client.readResource({ uri: 'projecto://tickets/PLAT-001/activity' });

    expect((overview.contents[0] as { text: string }).text).toContain('Platform (PLAT)');
    expect((overview.contents[0] as { text: string }).text).toContain('Project Manager');
    expect((guidelines.contents[0] as { text: string }).text).toContain('Development guidelines');
    expect((sprintResource.contents[0] as { text: string }).text).toContain('Sprint 1');
    expect((criteria.contents[0] as { text: string }).text).toContain('Tools list all tickets');
    expect((comments.contents[0] as { text: string }).text).toContain('Nested reply');
    expect((activityResource.contents[0] as { text: string }).text).toContain('Status changed');
  });

  it('lists prompts and builds a ticket analysis prompt', async () => {
    const { client } = await harness((call) => {
      if (call.method === 'GET' && call.path === '/tickets/PLAT-001') {
        return sampleTicket;
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/comments') {
        return [];
      }

      if (call.method === 'GET' && call.path === '/tickets/PLAT-001/activity') {
        return { items: [], meta: { total: 0, pages_fetched: 1, returned: 0 } };
      }

      return jsonResponse(call);
    });

    const { prompts } = await client.listPrompts();
    expect(prompts.map((prompt) => prompt.name).sort()).toEqual([
      'analyze_ticket',
      'implement_ticket',
      'prepare_for_testing',
      'review_ticket',
      'summarize_sprint'
    ]);

    const prompt = await client.getPrompt({ name: 'analyze_ticket', arguments: { ticket: 'PLAT-001' } });
    const text = JSON.stringify(prompt.messages);

    expect(text).toContain('senior software engineer');
    expect(text).toContain('Expose a scoped agent API');
  });
});
