/**
 * Small shared API query cache: deduplicates in-flight requests, keeps one polling timer per URL and notifies all
 * subscribers when fresh data arrives.
 */
export type QueryState<T> =
  | { status: 'loading' }
  | { status: 'error'; error: string }
  | { status: 'ok'; data: T };

const CACHE_TTL_MS = 30_000;

interface Entry {
  state: QueryState<unknown>;
  expiresAt: number;
  listeners: Set<(state: QueryState<unknown>) => void>;
  inFlight: Promise<void> | null;
  controller: AbortController | null;
  timer: number | undefined;
  pollMs: number | undefined;
}

const entries = new Map<string, Entry>();

function getEntry(url: string): Entry {
  let entry = entries.get(url);
  if (entry === undefined) {
    entry = {
      state: { status: 'loading' },
      expiresAt: 0,
      listeners: new Set(),
      inFlight: null,
      controller: null,
      timer: undefined,
      pollMs: undefined,
    };
    entries.set(url, entry);
  }
  return entry;
}

function publish(entry: Entry, state: QueryState<unknown>): void {
  entry.state = state;
  for (const listener of entry.listeners) {
    listener(state);
  }
}

export function clearApiCache(): void {
  for (const entry of entries.values()) {
    if (entry.timer !== undefined) {
      window.clearInterval(entry.timer);
    }
    entry.controller?.abort();
  }
  entries.clear();
}

export function getQuerySnapshot<T>(url: string, pollMs?: number): QueryState<T> {
  const entry = entries.get(url);
  if (entry !== undefined) {
    if (pollMs === undefined && entry.expiresAt > Date.now() && entry.state.status === 'ok') {
      return entry.state as QueryState<T>;
    }
    if (pollMs !== undefined && entry.state.status !== 'loading') {
      return entry.state as QueryState<T>;
    }
  }
  if (pollMs === undefined) {
    const cached = entries.get(url);
    if (cached?.state.status === 'ok' && cached.expiresAt > Date.now()) {
      return cached.state as QueryState<T>;
    }
  }
  return { status: 'loading' };
}

function fetchInto(url: string, entry: Entry, pollMs?: number): Promise<void> {
  if (entry.inFlight !== null) {
    return entry.inFlight;
  }
  const controller = new AbortController();
  entry.controller = controller;
  const promise = (async (): Promise<void> => {
    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal: controller.signal,
      });
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }
      const data: unknown = await response.json();
      if (pollMs === undefined) {
        entry.expiresAt = Date.now() + CACHE_TTL_MS;
      }
      publish(entry, { status: 'ok', data });
    } catch (error) {
      if (!(error instanceof DOMException && error.name === 'AbortError')) {
        if (entry.state.status !== 'ok') {
          publish(entry, { status: 'error', error: error instanceof Error ? error.message : 'Fehler' });
        }
      }
    } finally {
      if (entry.controller === controller) {
        entry.inFlight = null;
        entry.controller = null;
      }
    }
  })();
  entry.inFlight = promise;
  return promise;
}

export function subscribeQuery<T>(
  url: string,
  pollMs: number | undefined,
  listener: (state: QueryState<T>) => void,
): () => void {
  const entry = getEntry(url);
  const wrapped = (state: QueryState<unknown>): void => listener(state as QueryState<T>);
  entry.listeners.add(wrapped);
  if (pollMs !== undefined) {
    entry.pollMs = pollMs;
    if (entry.timer === undefined) {
      entry.timer = window.setInterval(() => void fetchInto(url, entry, pollMs), pollMs);
    }
  }
  const fresh = pollMs === undefined && entry.expiresAt > Date.now() && entry.state.status === 'ok';
  if (!fresh) {
    void fetchInto(url, entry, pollMs);
  }

  return () => {
    entry.listeners.delete(wrapped);
    if (entry.listeners.size > 0) {
      return;
    }
    if (entry.timer !== undefined) {
      window.clearInterval(entry.timer);
      entry.timer = undefined;
    }
    entry.controller?.abort();
    entry.controller = null;
    entry.inFlight = null;
    entry.pollMs = undefined;
  };
}
