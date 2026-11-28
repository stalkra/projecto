import { fileURLToPath } from 'node:url';
import { serveStdio } from '@modelcontextprotocol/server/stdio';
import { loadSkills } from '@modelcontextprotocol/server/ext/skills/node';
import type { SkillCatalog } from '@modelcontextprotocol/server/ext/skills';
import { AuditLogger } from './audit.js';
import { ProjectoApiClient } from './api/client.js';
import { loadConfig } from './config.js';
import { startHttpServer } from './http.js';
import { log } from './log.js';
import { createProjectoServer } from './server.js';

async function main(): Promise<void> {
  try {
    process.loadEnvFile();
  } catch {
    // .env is optional; production deployments pass environment variables directly.
  }

  const config = loadConfig();
  const audit = new AuditLogger(config.auditLogPath);
  const skills: SkillCatalog = await loadSkills(
    fileURLToPath(new URL('../skills', import.meta.url)),
    { strict: true }
  );

  log(`Loaded ${skills.entries.length} agent skills.`);

  if (config.transport === 'http') {
    const running = await startHttpServer(config, audit, skills);
    const base = `http://${config.httpHost}:${running.port}${config.httpPath}`;

    log(`HTTP transport listening at ${base}`);
    log(`Health check: http://${config.httpHost}:${running.port}/healthz`);
    log(`Projecto API: ${config.apiUrl}`);

    const shutdown = async (): Promise<void> => {
      log('Shutting down...');
      await running.close();
      process.exit(0);
    };

    process.once('SIGINT', () => void shutdown());
    process.once('SIGTERM', () => void shutdown());

    return;
  }

  const handle = serveStdio(
    () =>
      createProjectoServer({
        client: new ProjectoApiClient({
          baseUrl: config.apiUrl,
          apiKey: config.apiKey as string,
          agentName: config.agentName,
          ...(config.agentId ? { agentId: config.agentId } : {}),
          timeoutMs: config.timeoutMs,
          maxRetries: config.maxRetries,
          maxPages: config.maxPages
        }),
        audit,
        agentName: config.agentName,
        skills
      }),
    {
      onerror: (error) => log(`stdio error: ${error.message}`)
    }
  );

  log(`stdio transport ready (API: ${config.apiUrl})`);

  const shutdown = async (): Promise<void> => {
    await handle.close();
    process.exit(0);
  };

  process.once('SIGINT', () => void shutdown());
  process.once('SIGTERM', () => void shutdown());
}

main().catch((error: unknown) => {
  log(error instanceof Error ? error.message : 'Failed to start the MCP server.');
  process.exit(1);
});
