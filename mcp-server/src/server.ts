import { McpServer } from '@modelcontextprotocol/server';
import type { SkillCatalog } from '@modelcontextprotocol/server/ext/skills';
import type { AuditSink } from './audit.js';
import type { ProjectoApi } from './api/client.js';
import { VERSION } from './version.js';
import { registerProjectTools } from './tools/projects.js';
import { registerSprintTools } from './tools/sprints.js';
import { registerTicketTools } from './tools/tickets.js';
import { registerCommentTools } from './tools/comments.js';
import { registerAttachmentTools } from './tools/attachments.js';
import { registerProjectoResources } from './resources.js';
import { registerProjectoPrompts } from './prompts.js';
import type { ToolContext } from './lib/result.js';

export interface ProjectoServerOptions {
  client: ProjectoApi;
  audit: AuditSink;
  agentName: string;
  skills?: SkillCatalog;
}

export function createProjectoServer(options: ProjectoServerOptions): McpServer {
  const server = new McpServer(
    { name: 'projecto', version: VERSION },
    { maxToolInputElements: 50_000 }
  );

  const context: ToolContext = {
    client: options.client,
    audit: options.audit,
    agentName: options.agentName
  };

  registerProjectTools(server, context);
  registerSprintTools(server, context);
  registerTicketTools(server, context);
  registerCommentTools(server, context);
  registerAttachmentTools(server, context);
  registerProjectoResources(server, context);
  registerProjectoPrompts(server, context);

  if (options.skills) {
    options.skills.attach(server);
  }

  return server;
}
