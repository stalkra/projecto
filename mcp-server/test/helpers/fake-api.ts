import type { ProjectoApi, Query, PaginateOptions } from '../../src/api/client.js';
import type { DownloadedFile, PaginatedResult } from '../../src/api/types.js';

export interface FakeCall {
  method: string;
  path: string;
  query?: Query;
  body?: unknown;
  form?: FormData;
  options?: PaginateOptions;
}

export type FakeResponder = (call: FakeCall) => unknown | Promise<unknown>;

export class FakeApi implements ProjectoApi {
  readonly calls: FakeCall[] = [];

  constructor(private readonly responder: FakeResponder) {}

  async get<T>(path: string, query?: Query): Promise<T> {
    return (await this.invoke({ method: 'GET', path, query })) as T;
  }

  async post<T>(path: string, body: unknown): Promise<T> {
    return (await this.invoke({ method: 'POST', path, body })) as T;
  }

  async patch<T>(path: string, body: unknown): Promise<T> {
    return (await this.invoke({ method: 'PATCH', path, body })) as T;
  }

  async delete<T>(path: string): Promise<T> {
    return (await this.invoke({ method: 'DELETE', path })) as T;
  }

  async paginate<T>(path: string, query?: Query, options?: PaginateOptions): Promise<PaginatedResult<T>> {
    return (await this.invoke({ method: 'GET', path, query, options })) as PaginatedResult<T>;
  }

  async upload<T>(path: string, form: FormData): Promise<T> {
    return (await this.invoke({ method: 'POST', path, form })) as T;
  }

  async download(path: string): Promise<DownloadedFile> {
    return (await this.invoke({ method: 'GET', path })) as DownloadedFile;
  }

  private async invoke(call: FakeCall): Promise<unknown> {
    this.calls.push(call);

    return this.responder(call);
  }
}

export const sampleTicket = {
  id: 10,
  key: 'PLAT-001',
  number: 1,
  project_id: 1,
  project: { id: 1, name: 'Platform', key: 'PLAT', status: 'active', status_label: 'Active' },
  title: 'Expose a scoped agent API',
  description: 'Build the MCP integration.',
  type: 'feature',
  type_label: 'Feature',
  priority: 'high',
  priority_label: 'High',
  status: 'in_progress',
  status_label: 'In Progress',
  assignee: { id: 2, name: 'Programmer 1', email: 'programmer1@projecto.test', role: 'developer', role_label: 'Developer', title: 'Programmer' },
  reporter: { id: 1, name: 'Admin 1', email: 'admin1@projecto.test', role: 'admin', role_label: 'Admin', title: 'Administrator' },
  due_date: null,
  estimate: 3,
  acceptance_criteria: ['Tools list all tickets', 'Errors are normalized'],
  labels: [{ id: 1, name: 'api', color: 'sky' }],
  relations: [
    {
      id: 5,
      type: 'blocks',
      label: 'Blocks',
      direction: 'out' as const,
      ticket: { id: 11, key: 'PLAT-002', title: 'Ship docs', type: 'task', status: 'todo', status_label: 'Todo', priority: 'medium', priority_label: 'Medium' }
    }
  ],
  children: [
    { id: 12, key: 'PLAT-003', title: 'Write tests', type: 'task', status: 'todo', status_label: 'Todo', priority: 'medium', priority_label: 'Medium' }
  ],
  closed_at: null,
  archived_at: null,
  created_at: '2026-11-28T10:00:00+00:00',
  updated_at: '2026-11-28T11:00:00+00:00'
};

export const sampleComment = {
  id: 1,
  ticket_id: 10,
  parent_id: null,
  body: 'Root comment',
  author: { id: 2, name: 'Programmer 1', email: 'programmer1@projecto.test', role: 'developer', role_label: 'Developer', title: 'Programmer' },
  edited_at: null,
  is_edited: false,
  replies: [
    {
      id: 2,
      ticket_id: 10,
      parent_id: 1,
      body: 'Nested reply',
      author: { id: 1, name: 'Admin 1', email: 'admin1@projecto.test', role: 'admin', role_label: 'Admin', title: 'Administrator' },
      edited_at: null,
      is_edited: false,
      replies: []
    }
  ]
};
