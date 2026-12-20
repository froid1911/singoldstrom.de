import { afterEach, describe, expect, it, vi } from 'vitest';
import {
  fetchAreaDetails,
  fetchNearbyPlace,
  fetchPlaceDetails,
  fetchPlaceSuggestions,
  fetchResolvedPlace,
  PlaceLookupError,
  requestBrowserPosition,
} from './placeLookup';

const json = (body: unknown, status = 200): Response =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

describe('placeLookup', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
    Object.defineProperty(navigator, 'geolocation', { configurable: true, value: undefined });
  });

  it('maps place detail errors to readable messages', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 404))));
    await expect(fetchPlaceDetails('99999')).rejects.toThrow('Diese PLZ wurde nicht gefunden.');

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 503))));
    await expect(fetchPlaceDetails('10317')).rejects.toThrow(
      'Ortsdienst gerade nicht erreichbar. Bitte nochmal versuchen.',
    );

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 500))));
    await expect(fetchPlaceDetails('10317')).rejects.toThrow('Ort konnte nicht geladen werden.');

    vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new Error('offline'))));
    await expect(fetchPlaceDetails('10317')).rejects.toBeInstanceOf(PlaceLookupError);

    vi.stubGlobal(
      'fetch',
      vi.fn(() => Promise.resolve(new Response('not json', { status: 200 }))),
    );
    await expect(fetchPlaceDetails('10317')).rejects.toThrow('Ort konnte nicht geladen werden.');
  });

  it('fetches area details and resolves suggestions by kind', async () => {
    const area = {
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
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json(area))));
    await expect(fetchAreaDetails('stadt-berlin')).resolves.toEqual(area);
    await expect(fetchResolvedPlace({ kind: 'area', key: 'stadt-berlin' })).resolves.toEqual(area);

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 404))));
    await expect(fetchAreaDetails('unbekannt')).rejects.toThrow('Dieses Gebiet wurde nicht gefunden.');
    await expect(fetchResolvedPlace({ kind: 'plz', plz: '99999' })).rejects.toThrow('Diese PLZ wurde nicht gefunden.');
  });

  it('rethrows aborts', async () => {
    const controller = new AbortController();
    controller.abort();
    vi.stubGlobal(
      'fetch',
      vi.fn(() => Promise.reject(new DOMException('Aborted', 'AbortError'))),
    );
    await expect(fetchPlaceDetails('10317', controller.signal)).rejects.toMatchObject({ name: 'AbortError' });
  });

  it('fetches suggestions and rejects failing search responses', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({ results: [{ plz: '10317' }] }))));
    await expect(fetchPlaceSuggestions('ber', new AbortController().signal)).resolves.toEqual([{ plz: '10317' }]);

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 500))));
    await expect(fetchPlaceSuggestions('ber', new AbortController().signal)).rejects.toThrow(
      'Ortssuche gerade nicht verfügbar.',
    );
  });

  it('fetches the nearby place and maps errors', async () => {
    const place = { plz: '10317', name: 'Berlin' };
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({ place }))));
    await expect(fetchNearbyPlace(52.5, 13.5)).resolves.toEqual(place);

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 404))));
    await expect(fetchNearbyPlace(48.85, 2.35)).rejects.toThrow('Kein Ort in der Nähe gefunden.');

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}, 500))));
    await expect(fetchNearbyPlace(52.5, 13.5)).rejects.toThrow('Standort konnte nicht zugeordnet werden.');

    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(json({}))));
    await expect(fetchNearbyPlace(52.5, 13.5)).rejects.toThrow('Standort konnte nicht zugeordnet werden.');

    vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new Error('offline'))));
    await expect(fetchNearbyPlace(52.5, 13.5)).rejects.toThrow('Standort konnte nicht zugeordnet werden.');
  });

  it('asks the browser for the position and handles unsupported/denied cases', async () => {
    await expect(requestBrowserPosition()).rejects.toThrow(
      'Standortbestimmung wird von diesem Browser nicht unterstützt.',
    );

    Object.defineProperty(navigator, 'geolocation', {
      configurable: true,
      value: {
        getCurrentPosition: (success: PositionCallback) =>
          success({ coords: { latitude: 52.5, longitude: 13.5 } } as GeolocationPosition),
      },
    });
    await expect(requestBrowserPosition()).resolves.toEqual({ latitude: 52.5, longitude: 13.5 });

    Object.defineProperty(navigator, 'geolocation', {
      configurable: true,
      value: {
        getCurrentPosition: (_success: PositionCallback, error?: PositionErrorCallback) =>
          error?.({ code: 1 } as GeolocationPositionError),
      },
    });
    await expect(requestBrowserPosition()).rejects.toThrow(
      'Standort nicht verfügbar. Bitte Zugriff erlauben oder PLZ eingeben.',
    );
  });
});
