import { flattenValidationErrors, isAbortError, parseRetryAfter, ProjectoApiError } from './errors.js';
import type {
  DownloadedFile,
  PaginatedResponse,
  PaginatedResult,
  PaginationMeta
} from './types.js';
import { VERSION } from '../version.js';

export type QueryValue = string | number | boolean | null | undefined | Array<string | number | boolean>;
export type Query = Record<string, QueryValue>;

export interface ApiClientOptions {
  baseUrl: string;
  apiKey: string;
  agentName: string;
  agentId?: string;
  timeoutMs: number;
  maxRetries: number;
  maxPages: number;
}

export interface PaginateOptions {
  page?: number;
  limit?: number;
  maxPages?: number;
}

export interface ProjectoApi {
  get<T>(path: string, query?: Query): Promise<T>;
  post<T>(path: string, body: unknown): Promise<T>;
  patch<T>(path: string, body: unknown): Promise<T>;
  delete<T>(path: string): Promise<T>;
  paginate<T>(path: string, query?: Query, options?: PaginateOptions): Promise<PaginatedResult<T>>;
  upload<T>(path: string, form: FormData): Promise<T>;
  download(path: string): Promise<DownloadedFile>;
}

interface SendOptions {
  body?: BodyInit;
  headers?: Record<string, string>;
}

const MAX_RETRY_WAIT_MS = 10_000;

function delay(ms: number): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function backoff(attempt: number): number {
  return Math.min(4_000, 250 * 2 ** attempt);
}

function isRetryableNetworkError(error: unknown): boolean {
  return !isAbortError(error);
}

function filenameFromDisposition(value: string | null): string | undefined {
  if (!value) {
    return undefined;
  }

  const utf8 = /filename\*=UTF-8''([^;]+)/i.exec(value);

  if (utf8?.[1]) {
    try {
      return decodeURIComponent(utf8[1]);
    } catch {
      return utf8[1];
    }
  }

  const quoted = /filename="([^"]+)"/i.exec(value);

  if (quoted?.[1]) {
    return quoted[1];
  }

  const plain = /filename=([^;]+)/i.exec(value);

  return plain?.[1]?.trim();
}

export class ProjectoApiClient implements ProjectoApi {
  constructor(private readonly options: ApiClientOptions) {}

  async get<T>(path: string, query?: Query): Promise<T> {
    return this.parse<T>(await this.send('GET', this.buildUrl(path, query)));
  }

  async post<T>(path: string, body: unknown): Promise<T> {
    return this.parse<T>(
      await this.send('POST', this.buildUrl(path), {
        body: JSON.stringify(body),
        headers: { 'Content-Type': 'application/json' }
      })
    );
  }

  async patch<T>(path: string, body: unknown): Promise<T> {
    return this.parse<T>(
      await this.send('PATCH', this.buildUrl(path), {
        body: JSON.stringify(body),
        headers: { 'Content-Type': 'application/json' }
      })
    );
  }

  async delete<T>(path: string): Promise<T> {
    return this.parse<T>(await this.send('DELETE', this.buildUrl(path)));
  }

  async upload<T>(path: string, form: FormData): Promise<T> {
    return this.parse<T>(await this.send('POST', this.buildUrl(path), { body: form }));
  }
  async download(path: string): Promise<DownloadedFile> {
    const response = await this.send('GET', this.buildUrl(path));
    const data = new Uint8Array(await response.arrayBuffer());
    const filename = filenameFromDisposition(response.headers.get('content-disposition'));

    return {
      data,
      contentType: response.headers.get('content-type') ?? 'application/octet-stream',
      ...(filename ? { filename } : {})
    };
  }

  async paginate<T>(path: string, query: Query = {}, options: PaginateOptions = {}): Promise<PaginatedResult<T>> {
    const page = options.page ?? 1;
    const limit = options.limit ?? 25;
    const maxPages = options.maxPages ?? this.options.maxPages;
    const items: T[] = [];
    let currentUrl: string | undefined = this.buildUrl(path, { ...query, page });
    let firstPage: PaginatedResponse<T> | undefined;
    let pages = 0;

    while (currentUrl && pages < maxPages && items.length < limit) {
      const response: PaginatedResponse<T> = await this.getUrl<PaginatedResponse<T>>(currentUrl);
      pages += 1;
      firstPage ??= response;
      items.push(...(response.data ?? []));

      if (items.length >= limit) {
        break;
      }

      const next: string | undefined = response.links?.next ?? undefined;

      if (!next) {
        break;
      }

      if (!this.sameOrigin(next)) {
        throw new ProjectoApiError(0, 'The Projecto API returned a pagination link outside the configured API origin.');
      }

      currentUrl = next;
    }

    const meta: PaginationMeta = {
      ...(firstPage?.meta?.current_page !== undefined
        ? { current_page: firstPage.meta.current_page }
        : { current_page: page }),
      ...(firstPage?.meta?.last_page !== undefined ? { last_page: firstPage.meta.last_page } : {}),
      ...(firstPage?.meta?.total !== undefined ? { total: firstPage.meta.total } : {}),
      ...(firstPage?.meta?.per_page !== undefined ? { per_page: firstPage.meta.per_page } : {}),
      pages_fetched: pages,
      returned: Math.min(items.length, limit)
    };

    return { items: items.slice(0, limit), meta };
  }

  private async getUrl<T>(url: string): Promise<T> {
    return this.parse<T>(await this.sendUrl('GET', url), false);
  }

  private async send(method: string, url: string, options: SendOptions = {}): Promise<Response> {
    return this.sendUrl(method, url, options);
  }

  private async sendUrl(method: string, url: string, options: SendOptions = {}): Promise<Response> {
    let attempt = 0;

    for (;;) {
      const controller = new AbortController();
      const timer = setTimeout(() => controller.abort(), this.options.timeoutMs);

      let response: Response;

      try {
        response = await fetch(url, {
          method,
          headers: {
            Accept: 'application/json',
            Authorization: `Bearer ${this.options.apiKey}`,
            'User-Agent': `projecto-mcp/${VERSION} (${this.options.agentName})`,
            'X-Projecto-Agent': this.options.agentName,
            ...(this.options.agentId ? { 'X-Projecto-Agent-Id': this.options.agentId } : {}),
            ...options.headers
          },
          ...(options.body ? { body: options.body } : {}),
          signal: controller.signal
        });
      } catch (error) {
        clearTimeout(timer);

        const timedOut = controller.signal.aborted;

        if (!timedOut && attempt < this.options.maxRetries && method === 'GET' && isRetryableNetworkError(error)) {
          await delay(backoff(attempt));
          attempt += 1;
          continue;
        }

        throw new ProjectoApiError(
          0,
          timedOut
            ? `The Projecto API did not respond within ${this.options.timeoutMs} ms.`
            : 'Could not reach the Projecto API. Check PROJECTO_API_URL and the network.',
          error instanceof Error ? error.message : undefined
        );
      }

      clearTimeout(timer);

      if (response.ok) {
        return response;
      }

      const apiError = await this.toApiError(response);
      const retryable =
        apiError.status === 429 || (method === 'GET' && [502, 503, 504].includes(apiError.status));

      if (retryable && attempt < this.options.maxRetries) {
        const waitMs = Math.min(
          apiError.retryAfterSeconds !== undefined ? apiError.retryAfterSeconds * 1_000 : backoff(attempt),
          MAX_RETRY_WAIT_MS
        );

        await delay(waitMs);
        attempt += 1;
        continue;
      }

      throw apiError;
    }
  }

  private async toApiError(response: Response): Promise<ProjectoApiError> {
    const retryAfterSeconds = parseRetryAfter(response.headers.get('retry-after'));
    const text = await response.text();
    let body: unknown;

    try {
      body = text ? JSON.parse(text) : undefined;
    } catch {
      body = undefined;
    }

    const record = body && typeof body === 'object' ? (body as Record<string, unknown>) : {};
    const message =
      typeof record.message === 'string' && record.message.trim()
        ? record.message
        : response.status === 401
          ? 'The Projecto API rejected the credentials.'
          : text.trim() || `Projecto API request failed with HTTP ${response.status}.`;
    const details = flattenValidationErrors(record.errors);

    return new ProjectoApiError(response.status, message, details, retryAfterSeconds);
  }

  private async parse<T>(response: Response, unwrapData = true): Promise<T> {
    if (response.status === 204) {
      return undefined as T;
    }

    const text = await response.text();

    if (!text) {
      return undefined as T;
    }

    try {
      const parsed = JSON.parse(text) as unknown;

      if (
        unwrapData &&
        parsed !== null &&
        typeof parsed === 'object' &&
        'data' in parsed
      ) {
        return (parsed as { data: T }).data;
      }

      return parsed as T;
    } catch {
      throw new ProjectoApiError(
        response.status,
        'The Projecto API returned a response that was not valid JSON.',
        text.slice(0, 200)
      );
    }
  }

  private buildUrl(path: string, query?: Query): string {
    const base = this.options.baseUrl.replace(/\/+$/, '');
    const suffix = path.startsWith('/') ? path : `/${path}`;
    const url = new URL(`${base}${suffix}`);

    if (query) {
      for (const [key, value] of Object.entries(query)) {
        if (value === undefined || value === null || value === '') {
          continue;
        }

        if (Array.isArray(value)) {
          for (const item of value) {
            url.searchParams.append(key, String(item));
          }
        } else {
          url.searchParams.set(key, String(value));
        }
      }
    }

    return url.toString();
  }

  private sameOrigin(candidate: string): boolean {
    try {
      return new URL(candidate).origin === new URL(this.options.baseUrl).origin;
    } catch {
      return false;
    }
  }
}
