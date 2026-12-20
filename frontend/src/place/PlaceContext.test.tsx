import { act, renderHook, waitFor } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import type { AreaDetails, PlaceDetails } from '../api/types';
import { PlaceProvider, usePlace } from './PlaceContext';

const berlin: PlaceDetails = {
  plz: '10317',
  name: 'Berlin',
  displayName: 'Berlin-Lichtenberg',
  district: 'Lichtenberg',
  state: 'Berlin',
  latitude: 52.5,
  longitude: 13.5,
  isDefault: false,
  dataAvailable: false,
};

const berlinArea: AreaDetails = {
  kind: 'area',
  key: 'stadt-berlin',
  level: 'city',
  name: 'Berlin',
  displayName: 'Berlin',
  district: null,
  state: 'Berlin',
  latitude: 52.52,
  longitude: 13.405,
  isDefault: false,
  plzCount: 190,
  dataAvailable: true,
};

const json = (body: unknown, status = 200): Response =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

describe('PlaceContext', () => {
  beforeEach(() => {
    window.history.replaceState(null, '', '/');
    window.localStorage.clear();
  });

  afterEach(() => {
    window.history.replaceState(null, '', '/');
  });

  it('falls back to Schwabmünchen without a provider or selection', () => {
    const { result } = renderHook(() => usePlace());

    expect(result.current.place).toBeNull();
    expect(result.current.plz).toBeNull();
    expect(result.current.areaKey).toBeNull();
    expect(result.current.placeName).toBe('Schwabmünchen');
  });

  it('loads a place from the URL parameter and stores it', async () => {
    window.history.replaceState(null, '', '/karte?plz=10317#top');
    const fetchMock = vi.fn(() => Promise.resolve(json(berlin)));
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.plz).toBe('10317');
    expect(result.current.place).toBeNull();
    await waitFor(() =>
      expect(result.current.place).toEqual({ plz: '10317', name: 'Berlin', displayName: 'Berlin-Lichtenberg' }),
    );
    expect(result.current.placeName).toBe('Berlin-Lichtenberg');
    expect(fetchMock).toHaveBeenCalledWith('/api/places/10317', expect.any(Object));
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: '10317', name: 'Berlin', displayName: 'Berlin-Lichtenberg' }),
    );
  });

  it('restores the selection from localStorage and refreshes it', async () => {
    window.localStorage.setItem(
      'singoldstrom.place',
      JSON.stringify({ plz: '10317', name: 'Alt', displayName: 'Alt-Lichtenberg' }),
    );
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json(berlin))));

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.placeName).toBe('Alt-Lichtenberg');
    await waitFor(() => expect(result.current.placeName).toBe('Berlin-Lichtenberg'));
    expect(result.current.plz).toBe('10317');
  });

  it('loads a stored postal code even when the name is missing', async () => {
    window.localStorage.setItem('singoldstrom.place', JSON.stringify({ plz: '10317' }));
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json(berlin))));

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.plz).toBe('10317');
    expect(result.current.place).toBeNull();
    await waitFor(() => expect(result.current.placeName).toBe('Berlin-Lichtenberg'));
  });

  it('prefers the URL over a different stored place', async () => {
    window.history.replaceState(null, '', '/?plz=10317');
    window.localStorage.setItem(
      'singoldstrom.place',
      JSON.stringify({ plz: '86830', name: 'Schwabmünchen', displayName: 'Schwabmünchen' }),
    );
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json(berlin))));

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.place).toBeNull();
    await waitFor(() => expect(result.current.place?.plz).toBe('10317'));
  });

  it('discards the selection when the place cannot be loaded', async () => {
    window.history.replaceState(null, '', '/?plz=99999');
    window.localStorage.setItem(
      'singoldstrom.place',
      JSON.stringify({ plz: '99999', name: 'Nirgendwo', displayName: 'Nirgendwo' }),
    );
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({ error: 'not found' }, 404))));

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.placeName).toBe('Nirgendwo');
    await waitFor(() => expect(result.current.place).toBeNull());
    expect(result.current.plz).toBeNull();
    expect(result.current.placeName).toBe('Schwabmünchen');
    expect(window.localStorage.getItem('singoldstrom.place')).toBeNull();
    expect(window.location.search).toBe('');
  });

  it('ignores invalid postal codes in URL and storage', () => {
    window.history.replaceState(null, '', '/?plz=1234');
    window.localStorage.setItem('singoldstrom.place', JSON.stringify({ plz: 'abcde', name: 'X', displayName: 'X' }));
    const fetchMock = vi.fn();
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.place).toBeNull();
    expect(result.current.plz).toBeNull();
    expect(result.current.areaKey).toBeNull();
    expect(result.current.placeName).toBe('Schwabmünchen');
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it('loads an area from the URL parameter and stores it', async () => {
    window.history.replaceState(null, '', '/karte?area=stadt-berlin#top');
    const fetchMock = vi.fn(() => Promise.resolve(json(berlinArea)));
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    expect(result.current.plz).toBe('stadt-berlin');
    expect(result.current.areaKey).toBe('stadt-berlin');
    expect(result.current.place).toBeNull();
    await waitFor(() =>
      expect(result.current.place).toEqual({
        plz: 'stadt-berlin',
        kind: 'area',
        level: 'city',
        name: 'Berlin',
        displayName: 'Berlin',
      }),
    );
    expect(result.current.placeName).toBe('Berlin');
    expect(fetchMock).toHaveBeenCalledWith('/api/areas/stadt-berlin', expect.any(Object));
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' }),
    );
  });

  it('restores a stored area and ignores invalid area parameters', async () => {
    window.localStorage.setItem(
      'singoldstrom.place',
      JSON.stringify({ plz: 'de', kind: 'area', level: 'country', name: 'Deutschland', displayName: 'Deutschland' }),
    );
    const fetchMock = vi.fn(() =>
      Promise.resolve(json({ ...berlinArea, key: 'de', level: 'country', name: 'Deutschland', displayName: 'Deutschland' })),
    );
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });
    expect(result.current.place?.kind).toBe('area');
    await waitFor(() => expect(result.current.place?.plz).toBe('de'));
    expect(result.current.plz).toBe('de');

    window.history.replaceState(null, '', '/?area=Ungueltig!');
    window.localStorage.clear();
    const secondFetch = vi.fn();
    vi.stubGlobal('fetch', secondFetch);
    const second = renderHook(() => usePlace(), { wrapper: PlaceProvider });
    expect(second.result.current.place).toBeNull();
    expect(secondFetch).not.toHaveBeenCalled();
  });

  it('writes area and postal-code parameters without mixing them', async () => {
    window.history.replaceState(null, '', '/karte?foo=1&plz=10317#abschnitt');
    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    await act(async () => {
      result.current.setPlace({
        plz: 'stadt-berlin',
        kind: 'area',
        level: 'city',
        name: 'Berlin',
        displayName: 'Berlin',
      });
    });
    await waitFor(() => expect(window.location.search).toBe('?foo=1&area=stadt-berlin'));
    expect(window.location.hash).toBe('#abschnitt');
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' }),
    );

    await act(async () => {
      result.current.setPlace({ plz: '10317', name: 'Berlin', displayName: 'Berlin-Lichtenberg' });
    });
    await waitFor(() => expect(window.location.search).toBe('?foo=1&plz=10317'));
    expect(result.current.plz).toBe('10317');
  });

  it('keeps the default place when the user leaves while a deep link is preparing', async () => {
    window.history.replaceState(null, '', '/?plz=10317');
    const fetchMock = vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const url = typeof input === 'string' ? input : input instanceof URL ? input.toString() : input.url;
      if (url === '/api/places/10317') {
        return Promise.resolve(json(berlin));
      }
      if (url === '/api/places/10317/refresh') {
        return new Promise<Response>((_resolve, reject) => {
          init?.signal?.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')));
        });
      }
      return Promise.resolve(new Response('', { status: 404 }));
    });
    vi.stubGlobal('fetch', fetchMock);

    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });
    await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/api/places/10317/refresh', expect.any(Object)));

    act(() => {
      result.current.setPlace(null);
    });
    await act(async () => {
      await Promise.resolve();
      await Promise.resolve();
    });

    expect(result.current.place).toBeNull();
    expect(result.current.placeName).toBe('Schwabmünchen');
    expect(window.location.search).toBe('');
  });

  it('updates the URL while preserving path, other parameters and hash', async () => {
    window.history.replaceState(null, '', '/karte?foo=1#abschnitt');
    const { result } = renderHook(() => usePlace(), { wrapper: PlaceProvider });

    await act(async () => {
      result.current.setPlace({ plz: '10317', name: 'Berlin', displayName: 'Berlin-Lichtenberg' });
    });
    await waitFor(() => expect(result.current.placeName).toBe('Berlin-Lichtenberg'));
    expect(result.current.plz).toBe('10317');
    expect(window.location.pathname).toBe('/karte');
    expect(window.location.search).toBe('?foo=1&plz=10317');
    expect(window.location.hash).toBe('#abschnitt');
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: '10317', name: 'Berlin', displayName: 'Berlin-Lichtenberg' }),
    );

    act(() => {
      result.current.setPlace(null);
    });
    expect(result.current.place).toBeNull();
    expect(result.current.plz).toBeNull();
    expect(window.location.pathname).toBe('/karte');
    expect(window.location.search).toBe('?foo=1');
    expect(window.localStorage.getItem('singoldstrom.place')).toBeNull();
  });
});
