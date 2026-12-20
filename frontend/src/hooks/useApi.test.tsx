import { act, renderHook, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import type { PlaceDetails } from '../api/types';
import { PlaceProvider, usePlace } from '../place/PlaceContext';
import { useApi, withPlaceParam } from './useApi';

const ok = (body: unknown): Response => new Response(JSON.stringify(body), { status: 200 });

const placeDetails = (plz: string): PlaceDetails => ({
  plz,
  name: 'Ort',
  displayName: `Ort ${plz}`,
  district: null,
  state: null,
  latitude: 0,
  longitude: 0,
  isDefault: false,
  dataAvailable: false,
});

describe('useApi', () => {
  afterEach(() => {
    window.history.replaceState(null, '', '/');
  });
  it('loads data', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(ok({ a: 1 }))));
    const { result } = renderHook(() => useApi<{ a: number }>('/api/x'));

    expect(result.current.status).toBe('loading');
    await waitFor(() => expect(result.current).toEqual({ status: 'ok', data: { a: 1 } }));
  });

  it('reuses a fresh non-polling response', async () => {
    const fetchMock = vi.fn(() => Promise.resolve(ok({ cached: true })));
    vi.stubGlobal('fetch', fetchMock);
    const first = renderHook(() => useApi<{ cached: boolean }>('/api/cache-test'));
    await waitFor(() => expect(first.result.current).toEqual({ status: 'ok', data: { cached: true } }));
    first.unmount();

    const second = renderHook(() => useApi<{ cached: boolean }>('/api/cache-test'));
    await waitFor(() => expect(second.result.current).toEqual({ status: 'ok', data: { cached: true } }));
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it('reports HTTP and network errors', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(new Response('', { status: 503 }))));
    const { result } = renderHook(() => useApi('/api/x'));
    await waitFor(() => expect(result.current).toEqual({ status: 'error', error: 'HTTP 503' }));

    vi.stubGlobal('fetch', vi.fn(() => Promise.reject('offline')));
    const second = renderHook(() => useApi('/api/y'));
    await waitFor(() => expect(second.result.current).toEqual({ status: 'error', error: 'Fehler' }));
  });

  it('polls and keeps old data when a refresh fails', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    const fetchMock = vi
      .fn()
      .mockResolvedValueOnce(ok({ v: 1 }))
      .mockRejectedValueOnce(new Error('down'))
      .mockResolvedValueOnce(ok({ v: 2 }));
    vi.stubGlobal('fetch', fetchMock);

    const { result, unmount } = renderHook(() => useApi<{ v: number }>('/api/live', 1000));
    await waitFor(() => expect(result.current).toEqual({ status: 'ok', data: { v: 1 } }));

    await act(async () => {
      await vi.advanceTimersByTimeAsync(1000);
    });
    expect(result.current).toEqual({ status: 'ok', data: { v: 1 } });

    await act(async () => {
      await vi.advanceTimersByTimeAsync(1000);
    });
    await waitFor(() => expect(result.current).toEqual({ status: 'ok', data: { v: 2 } }));
    expect(fetchMock).toHaveBeenCalledTimes(3);
    unmount();
  });

  it('ignores aborted requests after unmount', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn((_url: string, init: RequestInit) => new Promise((_, reject) => init.signal?.addEventListener('abort', () => reject(new DOMException('x', 'AbortError'))))),
    );
    const { result, unmount } = renderHook(() => useApi('/api/slow'));
    unmount();
    expect(result.current.status).toBe('loading');
  });

  it('adds the place parameter only once and only to API URLs', () => {
    expect(withPlaceParam('/api/x', '10317')).toBe('/api/x?plz=10317');
    expect(withPlaceParam('/api/x?foo=1', '10317')).toBe('/api/x?foo=1&plz=10317');
    expect(withPlaceParam('/api/x?plz=10115', '10317')).toBe('/api/x?plz=10115');
    expect(withPlaceParam('/api/x', null, 'stadt-berlin')).toBe('/api/x?area=stadt-berlin');
    expect(withPlaceParam('/api/x?foo=1', null, 'de')).toBe('/api/x?foo=1&area=de');
    expect(withPlaceParam('/api/x?area=de', null, 'stadt-berlin')).toBe('/api/x?area=de');
    expect(withPlaceParam('/tiles/1/2/3.png', '10317')).toBe('/tiles/1/2/3.png');
    expect(withPlaceParam('/api/x', null)).toBe('/api/x');
  });

  it('appends the selected postal code to API requests', async () => {
    window.history.replaceState(null, '', '/?plz=10317');
    const fetchMock = vi.fn((input: RequestInfo | URL) => {
      const url = typeof input === 'string' ? input : input instanceof URL ? input.pathname : input.url;
      if (url.startsWith('/api/places/')) {
        return Promise.resolve(ok(placeDetails(url.slice('/api/places/'.length))));
      }
      return Promise.resolve(ok({ a: 1 }));
    });
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => useApi<{ a: number }>('/api/x'), { wrapper: PlaceProvider });

    await waitFor(() => expect(result.current).toEqual({ status: 'ok', data: { a: 1 } }));
    expect(fetchMock.mock.calls.map(([url]) => String(url))).toContain('/api/x?plz=10317');
  });

  it('appends the selected area and refetches on place changes', async () => {
    window.history.replaceState(null, '', '/?area=de');
    const fetchMock = vi.fn((input: RequestInfo | URL) => {
      const url = typeof input === 'string' ? input : input instanceof URL ? input.pathname : input.url;
      if (url.startsWith('/api/areas/')) {
        return Promise.resolve(
          ok({
            kind: 'area',
            key: 'de',
            level: 'country',
            name: 'Deutschland',
            displayName: 'Deutschland',
            district: null,
            state: null,
            latitude: 51,
            longitude: 10,
            isDefault: false,
            plzCount: 10815,
            dataAvailable: true,
          }),
        );
      }
      const area = new URL(url, 'http://localhost').searchParams.get('area');
      return Promise.resolve(ok({ area }));
    });
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => ({ api: useApi<{ area: string | null }>('/api/x'), place: usePlace() }), {
      wrapper: PlaceProvider,
    });

    await waitFor(() => expect(result.current.api).toEqual({ status: 'ok', data: { area: 'de' } }));
    const urls = fetchMock.mock.calls.map(([url]) => String(url));
    expect(urls).toContain('/api/x?area=de');
    expect(urls).not.toContain('/api/x?plz=de');
  });

  it('refetches when the selected place changes', async () => {
    window.history.replaceState(null, '', '/?plz=10317');
    const fetchMock = vi.fn((input: RequestInfo | URL) => {
      const url = typeof input === 'string' ? input : input instanceof URL ? input.pathname : input.url;
      if (url.startsWith('/api/places/')) {
        return Promise.resolve(ok(placeDetails(url.slice('/api/places/'.length))));
      }
      const plz = new URL(url, 'http://localhost').searchParams.get('plz');
      return Promise.resolve(ok({ plz }));
    });
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => ({ api: useApi<{ plz: string | null }>('/api/x'), place: usePlace() }), {
      wrapper: PlaceProvider,
    });

    await waitFor(() => expect(result.current.api).toEqual({ status: 'ok', data: { plz: '10317' } }));
    act(() => {
      result.current.place.setPlace({ plz: '10115', name: 'Berlin', displayName: 'Berlin-Mitte' });
    });
    await waitFor(() => expect(result.current.api).toEqual({ status: 'ok', data: { plz: '10115' } }));
    expect(fetchMock.mock.calls.map(([url]) => String(url))).toContain('/api/x?plz=10115');
  });

  it('skips polls while the tab is hidden and catches up when it shows again', async () => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    const fetchMock = vi.fn(() => Promise.resolve(ok({ v: 1 })));
    vi.stubGlobal('fetch', fetchMock);
    let visibility: DocumentVisibilityState = 'visible';
    vi.spyOn(document, 'visibilityState', 'get').mockImplementation(() => visibility);

    const { result, unmount } = renderHook(() => useApi<{ v: number }>('/api/live', 1000, { pauseWhenHidden: true }));
    await waitFor(() => expect(result.current.status).toBe('ok'));
    expect(fetchMock).toHaveBeenCalledTimes(1);

    visibility = 'hidden';
    await act(async () => {
      await vi.advanceTimersByTimeAsync(3000);
    });
    expect(fetchMock).toHaveBeenCalledTimes(1);

    visibility = 'visible';
    await act(async () => {
      document.dispatchEvent(new Event('visibilitychange'));
      await vi.advanceTimersByTimeAsync(0);
    });
    expect(fetchMock).toHaveBeenCalledTimes(2);
    unmount();
    vi.useRealTimers();
  });

  it('does not load at all when disabled', async () => {
    const fetchMock = vi.fn(() => Promise.resolve(new Response('{"value":1}', { status: 200 })));
    vi.stubGlobal('fetch', fetchMock);
    const { result, rerender } = renderHook(({ enabled }) => useApi<{ value: number }>('/api/x', 1000, { enabled }), {
      initialProps: { enabled: false },
    });

    await new Promise((resolve) => setTimeout(resolve, 10));
    expect(fetchMock).not.toHaveBeenCalled();
    expect(result.current.status).toBe('loading');

    rerender({ enabled: true });
    await waitFor(() => expect(result.current.status).toBe('ok'));
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });
});
