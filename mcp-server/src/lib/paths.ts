export function ticketPath(ref: string): string {
  return `/tickets/${encodeURIComponent(ref)}`;
}

export function commentPath(commentId: number): string {
  return `/comments/${commentId}`;
}

export function attachmentPath(ticket: string, attachmentId: number): string {
  return `${ticketPath(ticket)}/attachments/${attachmentId}`;
}

export function ticketTarget(ref: string): string {
  return `ticket:${ref}`;
}
