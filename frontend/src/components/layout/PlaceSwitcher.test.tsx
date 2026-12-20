import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi, type Mock } from 'vitest';
import type { AreaDetails, PlaceDetails, PlaceSuggestion } from '../../api/types';
import { PlaceProvider } from '../../place/PlaceContext';
import { PlaceSwitcher } from './PlaceSwitcher';

const berlin: PlaceDetails = {
  plz: '10317',
  name: 'Berlin',
  displayName: 'Berlin',
  district: null,
  state: 'Berlin',
  latitude: 52.4979,
  longitude: 13.4908,
  isDefault: false,
  dataAvailable: false,
};

const hamburg: PlaceDetails = {
  plz: '20095',
  name: 'Hamburg',
  displayName: 'Hamburg',
  district: null,
  state: 'Hamburg',
  latitude: 53.5521,
  longitude: 10.0004,
  isDefault: false,
  dataAvailable: false,
};

const json = (body: unknown, status = 200): Response =>
  new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

const suggestion = (place: PlaceDetails): PlaceSuggestion => ({ ...place, known: false });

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

const lichtenbergArea: AreaDetails = {
  ...berlinArea,
  key: 'bezirk-berlin-lichtenberg',
  level: 'district',
  displayName: 'Berlin-Lichtenberg',
  district: 'Lichtenberg',
  plzCount: 12,
};

const germanyArea: AreaDetails = {
  ...berlinArea,
  key: 'de',
  level: 'country',
  name: 'Deutschland',
  displayName: 'Deutschland',
  state: null,
  plzCount: 10815,
};

const areaSuggestion = (area: AreaDetails): PlaceSuggestion => ({ ...area, known: false });

const AREA_FIXTURES: Record<string, AreaDetails> = {
  de: germanyArea,
  'stadt-berlin': berlinArea,
  'bezirk-berlin-lichtenberg': lichtenbergArea,
  'stadt-hamburg': { ...berlinArea, key: 'stadt-hamburg', name: 'Hamburg', displayName: 'Hamburg', state: 'Hamburg' },
  'stadt-muenchen': { ...berlinArea, key: 'stadt-muenchen', name: 'München', displayName: 'München', state: 'Bayern' },
  'stadt-koeln': { ...berlinArea, key: 'stadt-koeln', name: 'Köln', displayName: 'Köln', state: 'Nordrhein-Westfalen' },
  'stadt-frankfurt-am-main': {
    ...berlinArea,
    key: 'stadt-frankfurt-am-main',
    name: 'Frankfurt am Main',
    displayName: 'Frankfurt am Main',
    state: 'Hessen',
  },
  'stadt-stuttgart': { ...berlinArea, key: 'stadt-stuttgart', name: 'Stuttgart', displayName: 'Stuttgart', state: 'Baden-Württemberg' },
  'stadt-leipzig': { ...berlinArea, key: 'stadt-leipzig', name: 'Leipzig', displayName: 'Leipzig', state: 'Sachsen' },
  'stadt-dresden': { ...berlinArea, key: 'stadt-dresden', name: 'Dresden', displayName: 'Dresden', state: 'Sachsen' },
};

interface FetchOverrides {
  search?: (query: string) => Promise<Response> | Response;
  place?: (plz: string) => Promise<Response> | Response;
  area?: (key: string) => Promise<Response> | Response;
  nearby?: () => Promise<Response> | Response;
}

function mockPlacesFetch(overrides: FetchOverrides = {}): Mock {
  const fetchMock = vi.fn((input: RequestInfo | URL) => {
    const url = typeof input === 'string' ? input : input instanceof URL ? input.pathname + input.search : input.url;
    if (url.startsWith('/api/places/search')) {
      const query = new URL(url, 'http://localhost').searchParams.get('q') ?? '';
      if (overrides.search) {
        return Promise.resolve(overrides.search(query));
      }
      const results = /103|berlin/i.test(query) ? [suggestion(berlin)] : [];
      return Promise.resolve(json({ results }));
    }
    if (url.startsWith('/api/places/nearby')) {
      return Promise.resolve(overrides.nearby ? overrides.nearby() : json({ place: berlin }));
    }
    if (url.startsWith('/api/areas/')) {
      const key = url.slice('/api/areas/'.length).split('?')[0] ?? '';
      if (overrides.area) {
        return Promise.resolve(overrides.area(key));
      }
      const fixture = AREA_FIXTURES[key];
      return Promise.resolve(fixture ? json(fixture) : json({ error: 'not found' }, 404));
    }
    const match = /^\/api\/places\/(\d{5})/.exec(url);
    if (match) {
      const plz = match[1] ?? '';
      if (overrides.place) {
        return Promise.resolve(overrides.place(plz));
      }
      if (plz === '10317') {
        return Promise.resolve(json(berlin));
      }
      if (plz === '10115') {
        return Promise.resolve(json({ ...berlin, plz: '10115', latitude: 52.5323, longitude: 13.3846 }));
      }
      if (plz === '20095') {
        return Promise.resolve(json(hamburg));
      }
      return Promise.resolve(json({ error: 'not found' }, 404));
    }
    return Promise.resolve(json({}, 500));
  });
  vi.stubGlobal('fetch', fetchMock);
  return fetchMock;
}

function renderSwitcher() {
  return render(
    <PlaceProvider>
      <PlaceSwitcher />
    </PlaceProvider>,
  );
}

function stubGeolocation(
  impl: ((success: PositionCallback, error?: PositionErrorCallback) => void) | undefined,
): void {
  Object.defineProperty(navigator, 'geolocation', {
    configurable: true,
    value: impl ? { getCurrentPosition: impl } : undefined,
  });
}

describe('PlaceSwitcher', () => {
  beforeEach(() => {
    window.history.replaceState(null, '', '/');
    window.localStorage.clear();
    stubGeolocation(undefined);
  });

  afterEach(() => {
    window.history.replaceState(null, '', '/');
    stubGeolocation(undefined);
  });

  it('shows the default place and opens the panel with search, locate and quick picks', async () => {
    const user = userEvent.setup();
    renderSwitcher();

    const trigger = screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' });
    expect(trigger).toHaveAttribute('aria-expanded', 'false');
    expect(trigger).toHaveTextContent('Schwabmünchen');

    await user.click(trigger);
    expect(trigger).toHaveAttribute('aria-expanded', 'true');
    const dialog = screen.getByRole('dialog', { name: 'Ort wechseln' });
    expect(dialog).toBeInTheDocument();
    const input = screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' });
    expect(dialog).toContainElement(input);
    expect(input).toHaveFocus();
    expect(input).toHaveAttribute('placeholder', 'Ort, Bezirk oder PLZ eingeben');
    expect(screen.getByText('z. B. Berlin, Lichtenberg oder 10317')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Meinen Standort verwenden' })).toBeInTheDocument();
    for (const city of ['Deutschland', 'Berlin', 'Hamburg', 'München', 'Köln', 'Frankfurt', 'Stuttgart', 'Leipzig', 'Dresden']) {
      expect(screen.getByRole('button', { name: city })).toBeInTheDocument();
    }
    expect(screen.getByRole('button', { name: 'Schließen' })).toBeInTheDocument();
  });

  it('searches suggestions by PLZ or name and selects with the keyboard', async () => {
    const user = userEvent.setup();
    const fetchMock = mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    const input = screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' });
    await user.type(input, '10317');

    const option = await screen.findByRole('option', { name: /10317/ });
    expect(option).toHaveTextContent('Berlin');
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/places/search?q=10317',
      expect.objectContaining({ signal: expect.anything() }),
    );
    expect(input).toHaveAttribute('aria-expanded', 'true');

    await user.keyboard('{ArrowDown}');
    expect(screen.getByRole('option', { selected: true })).toBe(option);
    await user.keyboard('{Enter}');

    const trigger = await screen.findByRole('button', { name: 'Ort ändern: Berlin' });
    expect(trigger).toHaveTextContent('Berlin');
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    expect(fetchMock).toHaveBeenCalledWith('/api/places/10317', {
      headers: { Accept: 'application/json' },
      signal: null,
    });
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: '10317', name: 'Berlin', displayName: 'Berlin' }),
    );
    expect(window.localStorage.getItem('singoldstrom.recentPlaces')).toBe(
      JSON.stringify([{ plz: '10317', name: 'Berlin', displayName: 'Berlin' }]),
    );
    expect(window.location.search).toBe('?plz=10317');
    expect(screen.getByText('Daten für Berlin werden angezeigt.')).toBeInTheDocument();
  });

  it('selects a suggestion with the mouse', async () => {
    const user = userEvent.setup();
    mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), 'berlin');
    const option = await screen.findByRole('option', { name: /10317/ });
    await user.click(option);

    expect(await screen.findByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
  });

  it('accepts a full postal code on Enter even before the suggestions arrive', async () => {
    const user = userEvent.setup();
    const fetchMock = mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), '10317{Enter}');

    expect(await screen.findByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
    expect(fetchMock).toHaveBeenCalledWith('/api/places/10317', {
      headers: { Accept: 'application/json' },
      signal: null,
    });
  });

  it('shows empty results and search errors', async () => {
    const user = userEvent.setup();
    mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), 'xyz');
    expect(await screen.findByText('Kein Ort gefunden.')).toBeInTheDocument();

    vi.unstubAllGlobals();
    mockPlacesFetch({ search: () => Promise.reject(new Error('offline')) });
    await user.clear(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), 'ber');
    expect(await screen.findByRole('alert')).toHaveTextContent('Ortssuche gerade nicht verfügbar. Bitte nochmal versuchen.');
  });

  it('reports unknown postal codes and service errors without changing the place', async () => {
    const user = userEvent.setup();
    mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    const input = screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' });
    await user.type(input, '99999{Enter}');
    expect(await screen.findByRole('alert')).toHaveTextContent('Diese PLZ wurde nicht gefunden.');
    expect(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' })).toBeInTheDocument();

    vi.unstubAllGlobals();
    mockPlacesFetch({ place: () => json({ error: 'down' }, 503) });
    await user.clear(input);
    await user.type(input, '10317{Enter}');
    expect(await screen.findByRole('alert')).toHaveTextContent('Ortsdienst gerade nicht erreichbar. Bitte nochmal versuchen.');
  });

  it('closes on outside click and on Escape with focus returning to the trigger', async () => {
    const user = userEvent.setup();
    renderSwitcher();

    const trigger = screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' });
    await user.click(trigger);
    expect(screen.getByRole('dialog')).toBeInTheDocument();
    await user.click(document.body);
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();

    await user.click(trigger);
    expect(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' })).toHaveFocus();
    await user.keyboard('{Escape}');
    expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
    expect(trigger).toHaveFocus();
  });

  it('switches with quick picks, recent places and back to the default', async () => {
    const user = userEvent.setup();
    mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.click(screen.getByRole('button', { name: 'Hamburg' }));
    const hamburgTrigger = await screen.findByRole('button', { name: 'Ort ändern: Hamburg' });
    expect(hamburgTrigger).toBeInTheDocument();

    await user.click(hamburgTrigger);
    expect(screen.getByRole('button', { name: 'Standardort (Schwabmünchen)' })).toBeInTheDocument();
    // The current place is not offered under "Zuletzt"
    expect(screen.queryByRole('button', { name: /Hamburg Stadt/ })).not.toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Berlin' }));
    const berlinTrigger = await screen.findByRole('button', { name: 'Ort ändern: Berlin' });

    await user.click(berlinTrigger);
    const recentHamburg = screen.getByRole('button', { name: /Hamburg Stadt/ });
    await user.click(recentHamburg);
    expect(await screen.findByRole('button', { name: 'Ort ändern: Hamburg' })).toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Hamburg' }));
    await user.click(screen.getByRole('button', { name: 'Standardort (Schwabmünchen)' }));
    expect(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' })).toBeInTheDocument();
    expect(window.localStorage.getItem('singoldstrom.place')).toBeNull();
    expect(window.location.search).toBe('');
    expect(window.localStorage.getItem('singoldstrom.recentPlaces')).toContain('stadt-berlin');
  });

  it('uses the browser location and reports missing permission', async () => {
    const user = userEvent.setup();
    const fetchMock = mockPlacesFetch({
      nearby: () => json({ place: berlin }),
    });
    stubGeolocation((success) => success({ coords: { latitude: 52.49, longitude: 13.49 } } as GeolocationPosition));
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.click(screen.getByRole('button', { name: 'Meinen Standort verwenden' }));
    expect(await screen.findByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
    expect(fetchMock).toHaveBeenCalledWith(
      '/api/places/nearby?latitude=52.49&longitude=13.49',
      expect.objectContaining({ headers: { Accept: 'application/json' } }),
    );

    stubGeolocation((_success, error) => error?.({ code: 1 } as GeolocationPositionError));
    await user.click(screen.getByRole('button', { name: 'Ort ändern: Berlin' }));
    await user.click(screen.getByRole('button', { name: 'Meinen Standort verwenden' }));
    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Standort nicht verfügbar. Bitte Zugriff erlauben oder PLZ eingeben.',
    );
  });

  it('reports when no place is near the location', async () => {
    const user = userEvent.setup();
    mockPlacesFetch({ nearby: () => json({ error: 'not found' }, 404) });
    stubGeolocation((success) => success({ coords: { latitude: 48.85, longitude: 2.35 } } as GeolocationPosition));
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.click(screen.getByRole('button', { name: 'Meinen Standort verwenden' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('Kein Ort in der Nähe gefunden.');
  });

  it('reports quick-pick errors', async () => {
    const user = userEvent.setup();
    mockPlacesFetch({ area: () => json({ error: 'down' }, 500) });
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.click(screen.getByRole('button', { name: 'Berlin' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('Ort konnte nicht geladen werden.');
    expect(screen.getByRole('dialog')).toBeInTheDocument();
  });

  it('selects whole cities, boroughs and Germany from search results', async () => {
    const user = userEvent.setup();
    const fetchMock = mockPlacesFetch({
      search: (query) => {
        if (query === 'berlin') {
          return json({ results: [areaSuggestion(berlinArea), areaSuggestion(lichtenbergArea)] });
        }
        if (query === 'lichtenberg') {
          return json({ results: [areaSuggestion(lichtenbergArea)] });
        }
        if (query === 'deutschland') {
          return json({ results: [areaSuggestion(germanyArea)] });
        }
        return json({ results: [] });
      },
    });
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    const input = screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' });
    await user.type(input, 'berlin');
    const cityOption = await screen.findByRole('option', { name: /Stadt Berlin/ });
    expect(cityOption).toHaveTextContent('Berlin');
    await user.click(cityOption);

    expect(await screen.findByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
    expect(fetchMock).toHaveBeenCalledWith('/api/areas/stadt-berlin', {
      headers: { Accept: 'application/json' },
      signal: null,
    });
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' }),
    );
    expect(window.localStorage.getItem('singoldstrom.recentPlaces')).toBe(
      JSON.stringify([{ plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' }]),
    );
    expect(window.location.search).toBe('?area=stadt-berlin');
    expect(screen.getByText('Daten für Berlin werden angezeigt.')).toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Berlin' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), 'lichtenberg');
    await user.click(await screen.findByRole('option', { name: /Bezirk Berlin-Lichtenberg/ }));

    expect(await screen.findByRole('button', { name: 'Ort ändern: Berlin-Lichtenberg' })).toBeInTheDocument();
    expect(window.location.search).toBe('?area=bezirk-berlin-lichtenberg');
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({
        plz: 'bezirk-berlin-lichtenberg',
        kind: 'area',
        level: 'district',
        name: 'Berlin',
        displayName: 'Berlin-Lichtenberg',
      }),
    );
    expect(screen.getByText('Daten für Berlin-Lichtenberg werden angezeigt.')).toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Berlin-Lichtenberg' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), 'deutschland');
    await user.click(await screen.findByRole('option', { name: /Land Deutschland/ }));

    expect(await screen.findByRole('button', { name: 'Ort ändern: Deutschland' })).toBeInTheDocument();
    expect(window.location.search).toBe('?area=de');
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: 'de', kind: 'area', level: 'country', name: 'Deutschland', displayName: 'Deutschland' }),
    );
  });

  it('offers Germany as a quick pick', async () => {
    const user = userEvent.setup();
    const fetchMock = mockPlacesFetch();
    renderSwitcher();

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.click(screen.getByRole('button', { name: 'Deutschland' }));

    expect(await screen.findByRole('button', { name: 'Ort ändern: Deutschland' })).toBeInTheDocument();
    expect(fetchMock).toHaveBeenCalledWith('/api/areas/de', {
      headers: { Accept: 'application/json' },
      signal: null,
    });
    expect(window.location.search).toBe('?area=de');
  });
});
