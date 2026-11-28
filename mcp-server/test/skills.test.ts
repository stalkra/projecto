import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import { loadSkills } from '@modelcontextprotocol/server/ext/skills/node';
import { silentAudit } from '../src/audit.js';
import { createProjectoServer } from '../src/server.js';
import { FakeApi } from './helpers/fake-api.js';

const SKILLS_ROOT = fileURLToPath(new URL('../skills', import.meta.url));

describe('agent skills', () => {
  it('loads every skill with a matching name and description', async () => {
    const skills = await loadSkills(SKILLS_ROOT, { strict: true });
    const uris = skills.entries.map((skill) => skill.uri);
    const names = skills.entries.map((skill) => skill.frontmatter.name);

    expect(skills.entries).toHaveLength(10);
    expect(names).toEqual(
      expect.arrayContaining([
        'project-context',
        'analyze-ticket',
        'implement-ticket',
        'review-ticket',
        'prepare-for-testing',
        'summarize-sprint',
        'create-ticket',
        'triage-ticket',
        'plan-sprint',
        'link-dependencies'
      ])
    );
    expect(uris).toContain('skill://analyze-ticket/SKILL.md');
    expect(uris).toContain('skill://link-dependencies/SKILL.md');

    for (const skill of skills.entries) {
      expect(skill.frontmatter.description?.trim().length).toBeGreaterThan(20);
    }
  });

  it('attaches the catalog to a Projecto MCP server', async () => {
    const skills = await loadSkills(SKILLS_ROOT, { strict: true });
    const server = createProjectoServer({
      client: new FakeApi(() => {
        throw new Error('The skills test must not call the Projecto API.');
      }),
      audit: silentAudit,
      agentName: 'skills-test',
      skills
    });

    expect(server).toBeDefined();
  });
});
