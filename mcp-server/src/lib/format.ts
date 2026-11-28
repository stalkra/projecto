import type { Activity, Comment, Project, ProjectMember, Sprint, Ticket } from '../api/types.js';

function valueOrDash(value: unknown): string {
  if (value === null || value === undefined || value === '') {
    return '—';
  }

  return String(value);
}

function formatDate(value: string | null | undefined): string {
  if (!value) {
    return '—';
  }

  return value;
}

function formatUser(name: string | undefined, fallback = 'unassigned'): string {
  return name?.trim() || fallback;
}

export function formatAcceptanceCriteria(ticket: Ticket): string {
  const criteria = ticket.acceptance_criteria ?? [];
  const lines = [`# Acceptance criteria — ${ticket.key}`, '', ticket.title, ''];

  if (criteria.length === 0) {
    lines.push('_No acceptance criteria recorded._');
  } else {
    for (const [index, criterion] of criteria.entries()) {
      lines.push(`${index + 1}. ${criterion}`);
    }
  }

  return lines.join('\n');
}

export function formatCommentTree(comments: Comment[], depth = 0): string {
  if (comments.length === 0) {
    return '_No comments._';
  }

  const lines: string[] = [];
  const indent = '  '.repeat(depth);

  for (const comment of comments) {
    const author = comment.author?.name ?? 'Unknown author';
    const date = comment.created_at ?? '';
    const edited = comment.is_edited ? ' (edited)' : '';

    lines.push(`${indent}- **${author}** ${date ? `(${date})` : ''} — comment #${comment.id}${edited}`);

    for (const bodyLine of comment.body.split('\n')) {
      lines.push(`${indent}  ${bodyLine}`);
    }

    if (comment.attachments && comment.attachments.length > 0) {
      lines.push(`${indent}  Attachments: ${comment.attachments.map((attachment) => attachment.original_name).join(', ')}`);
    }

    if (comment.replies && comment.replies.length > 0) {
      lines.push(formatCommentTree(comment.replies, depth + 1));
    }
  }

  return lines.join('\n');
}

export function formatComments(ticket: Ticket, comments: Comment[]): string {
  return [`# Comments — ${ticket.key}`, '', ticket.title, '', formatCommentTree(comments)].join('\n');
}

export function formatActivityList(activity: Activity[]): string {
  if (activity.length === 0) {
    return '_No activity recorded._';
  }

  return activity
    .map((entry) => {
      const actor = entry.actor?.name ?? 'System';
      const date = entry.created_at ?? '';
      const change =
        entry.old_value !== null || entry.new_value !== null
          ? `: ${valueOrDash(entry.old_value)} → ${valueOrDash(entry.new_value)}`
          : '';

      return `- ${date ? `${date} — ` : ''}**${actor}** — ${entry.label}${change}`;
    })
    .join('\n');
}

export function formatActivity(ticket: Ticket, activity: Activity[]): string {
  return [`# Activity — ${ticket.key}`, '', ticket.title, '', formatActivityList(activity)].join('\n');
}

export function formatTicketDossier(
  ticket: Ticket,
  comments?: Comment[],
  activity?: Activity[]
): string {
  const lines: string[] = [
    `# ${ticket.key} — ${ticket.title}`,
    '',
    `- **Project:** ${ticket.project?.name ?? `#${ticket.project_id}`}${ticket.project?.key ? ` (${ticket.project.key})` : ''}`,
    `- **Type:** ${ticket.type_label ?? ticket.type}`,
    `- **Status:** ${ticket.status_label ?? ticket.status}`,
    `- **Priority:** ${ticket.priority_label ?? ticket.priority}`,
    `- **Assignee:** ${formatUser(ticket.assignee?.name)}`,
    `- **Reporter:** ${formatUser(ticket.reporter?.name, 'unknown')}`,
    `- **Sprint:** ${ticket.sprint?.name ?? 'Backlog'}`,
    `- **Due date:** ${formatDate(ticket.due_date)}`,
    `- **Estimate:** ${valueOrDash(ticket.estimate)}`,
    `- **Labels:** ${ticket.labels && ticket.labels.length > 0 ? ticket.labels.map((label) => label.name).join(', ') : '—'}`,
    `- **Created:** ${formatDate(ticket.created_at)}`,
    `- **Updated:** ${formatDate(ticket.updated_at)}`
  ];

  if (ticket.parent) {
    lines.push(`- **Parent:** ${ticket.parent.key} — ${ticket.parent.title}`);
  }

  if (ticket.children && ticket.children.length > 0) {
    lines.push('', '## Sub-tickets', '');

    for (const child of ticket.children) {
      lines.push(`- ${child.key} — ${child.title} (${child.status_label})`);
    }
  }

  if (ticket.relations && ticket.relations.length > 0) {
    lines.push('', '## Relations', '');

    for (const relation of ticket.relations) {
      lines.push(`- **${relation.label}** ${relation.ticket.key} — ${relation.ticket.title}`);
    }
  }

  lines.push('', '## Description', '', ticket.description?.trim() || '_No description._');

  if (ticket.technical_notes) {
    lines.push('', '## Technical notes', '', ticket.technical_notes);
  }

  if (ticket.expected_behavior || ticket.actual_behavior || ticket.steps_to_reproduce) {
    lines.push('', '## Bug details', '');

    if (ticket.expected_behavior) {
      lines.push(`**Expected:** ${ticket.expected_behavior}`, '');
    }

    if (ticket.actual_behavior) {
      lines.push(`**Actual:** ${ticket.actual_behavior}`, '');
    }

    if (ticket.steps_to_reproduce) {
      lines.push('**Steps to reproduce:**', '', ticket.steps_to_reproduce);
    }
  }

  lines.push('', '## Acceptance criteria', '');

  if (!ticket.acceptance_criteria || ticket.acceptance_criteria.length === 0) {
    lines.push('_No acceptance criteria recorded._');
  } else {
    for (const criterion of ticket.acceptance_criteria) {
      lines.push(`- ${criterion}`);
    }
  }

  if (comments) {
    lines.push('', '## Discussion', '', formatCommentTree(comments), '', `_Full thread: projecto://tickets/${ticket.key}/comments_`);
  }

  if (activity) {
    lines.push('', '## Recent activity', '', formatActivityList(activity), '', `_Full history: projecto://tickets/${ticket.key}/activity_`);
  }

  return lines.join('\n');
}

export function formatProjectOverview(
  project: Project,
  members?: ProjectMember[],
  sprints?: Sprint[]
): string {
  const lines = [
    `# ${project.name} (${project.key})`,
    '',
    `- **Status:** ${project.status_label ?? project.status}`,
    `- **Owner:** ${project.owner?.name ?? '—'}`,
    `- **Start date:** ${formatDate(project.start_date)}`,
    `- **Target date:** ${formatDate(project.target_date)}`,
    `- **Tickets:** ${project.tickets_count ?? '—'} total, ${project.open_tickets_count ?? '—'} open`,
    `- **Members:** ${project.members_count ?? members?.length ?? '—'}`,
    `- **Archived:** ${project.archived_at ? project.archived_at : 'no'}`,
    '',
    '## Description',
    '',
    project.description?.trim() || '_No description._'
  ];

  if (members && members.length > 0) {
    lines.push('', '## Members', '');

    for (const member of members) {
      lines.push(`- ${member.user.name} — ${member.role_label}${member.joined_at ? ` (joined ${member.joined_at})` : ''}`);
    }
  }

  if (sprints && sprints.length > 0) {
    lines.push('', '## Sprints', '');

    for (const sprint of sprints) {
      lines.push(
        `- #${sprint.id} ${sprint.name} — ${sprint.status_label}`
          + (sprint.tickets_count !== undefined ? ` · ${sprint.tickets_count} tickets` : '')
          + (sprint.closed_count !== undefined ? ` · ${sprint.closed_count} closed` : '')
      );
    }
  }

  return lines.join('\n');
}

export function formatGuidelines(project: Project): string {
  return [
    `# Development guidelines — ${project.name} (${project.key})`,
    '',
    'These guidelines are generated for AI agents working through the Projecto MCP server.',
    '',
    '## Workflow',
    '',
    '1. Discover the project and read the ticket dossier before changing anything.',
    '2. Keep acceptance criteria and the ticket description as the source of truth.',
    '3. Use the dedicated status tool to move a ticket; every move is written to the activity timeline.',
    '4. Discuss blockers in threaded comments and reply under the relevant comment.',
    '5. Link related tickets instead of duplicating context in descriptions.',
    '6. Attach designs, logs and specifications to the ticket so the next agent can find them.',
    '',
    '## Engineering rules',
    '',
    '- Inspect the existing implementation before proposing a rewrite.',
    '- Follow the repository conventions and run the narrowest relevant test suite.',
    '- Do not commit secrets, API keys or personal data.',
    '- Record validation evidence in a comment when work is ready for testing.',
    '',
    '## Ticket conventions',
    '',
    `- Ticket keys use the project prefix \`${project.key}-\` followed by a sequence number.`,
    '- Prefer sub-tickets for independently shippable work and relations for cross-cutting dependencies.',
    '- Bugs should include expected behavior, actual behavior and steps to reproduce.',
    '- Acceptance criteria should be observable and testable.',
    '',
    '## Project context',
    '',
    project.description?.trim() || '_No project description recorded._'
  ].join('\n');
}

export function formatSprint(sprint: Sprint, tasks: Ticket[]): string {
  const lines = [
    `# ${sprint.name}`,
    '',
    `- **Project:** #${sprint.project_id}`,
    `- **Status:** ${sprint.status_label ?? sprint.status}`,
    `- **Start date:** ${formatDate(sprint.start_date)}`,
    `- **End date:** ${formatDate(sprint.end_date)}`,
    `- **Tickets:** ${sprint.tickets_count ?? tasks.length}`,
    `- **Closed:** ${sprint.closed_count ?? tasks.filter((task) => task.status === 'closed').length}`,
    '',
    '## Description',
    '',
    sprint.description?.trim() || '_No sprint description._'
  ];

  if (tasks.length > 0) {
    lines.push('', '## Tickets', '');

    for (const task of tasks) {
      lines.push(
        `- ${task.key} — ${task.title} — ${task.status_label} · ${task.priority_label}`
          + (task.assignee ? ` · ${task.assignee.name}` : '')
      );
    }
  }

  return lines.join('\n');
}

export function formatServerInfo(): string {
  return [
    '# Projecto MCP server',
    '',
    'This server exposes the Projecto project management API to MCP-compatible agents.',
    '',
    '## Read workflow',
    '',
    '- `list_projects` → `get_project` → `list_sprints` / `search_tickets` → `get_ticket`.',
    '- Use `get_ticket_comments`, `get_ticket_activity` and `get_related_tickets` for context.',
    '- Resources provide the same read data as ready-to-read Markdown dossiers.',
    '',
    '## Write workflow',
    '',
    '- `create_ticket`, `create_subticket`, `update_ticket`, `update_ticket_status`, `assign_ticket`.',
    '- `add_ticket_comment` / `reply_to_comment` for discussion; `link_tickets` for dependencies.',
    '- Writes are performed through the Projecto API and are subject to the API key scopes and project roles.',
    '',
    '## Resources',
    '',
    '- `projecto://projects` — visible projects',
    '- `projecto://projects/{projectId}` — project overview',
    '- `projecto://projects/{projectId}/guidelines` — development guidelines',
    '- `projecto://projects/{projectId}/sprints/{sprintId}` — sprint details',
    '- `projecto://tickets/{ticket}` — full ticket dossier',
    '- `projecto://tickets/{ticket}/acceptance-criteria` — acceptance criteria',
    '- `projecto://tickets/{ticket}/comments` — threaded discussion',
    '- `projecto://tickets/{ticket}/activity` — activity history'
  ].join('\n');
}
