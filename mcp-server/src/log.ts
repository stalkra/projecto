export function log(message: string): void {
  process.stderr.write(`[projecto-mcp] ${message}\n`);
}
