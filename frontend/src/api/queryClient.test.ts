import { afterEach, describe, expect, it, vi } from 'vitest';
import { clearApiCache, subscribeQuery } from './queryClient';

describe('queryClient', () => {
  afterEach(() => {
    clearApiCache();
    vi.unstubAllGlobals();
  });

  it('keeps a resubscribed request when the aborted one settles', async () => {
    const signals: AbortSignal[] = [];
    let calls = 0;
    const fetchMock = vi.fn((_url: RequestInfo | URL, init?: RequestInit) => {
      const signal = init?.signal;
      if (signal) {
        signals.push(signal);
      }
      calls += 1;
      if (calls === 1) {
        return new Promise<Response>((_resolve, reject) => {
          signal?.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')));
        });
      }
      return new Promise<Response>(() => undefined);
    });
    vi.stubGlobal('fetch', fetchMock);

    const first = vi.fn();
    const unsubscribeFirst = subscribeQuery('/api/race', undefined, first);
    unsubscribeFirst();

    const second = vi.fn();
    const unsubscribeSecond = subscribeQuery('/api/race', undefined, second);
    // Let the aborted first request run its catch/finally after the resubscription.
    await Promise.resolve();
    await Promise.resolve();
    await Promise.resolve();

    const third = vi.fn();
    const unsubscribeThird = subscribeQuery('/api/race', undefined, third);
    expect(fetchMock).toHaveBeenCalledTimes(2);

    unsubscribeSecond();
    unsubscribeThird();
    expect(signals[1]?.aborted).toBe(true);
    expect(second).not.toHaveBeenCalled();
    expect(third).not.toHaveBeenCalled();
    expect(first).not.toHaveBeenCalled();
  });
});
