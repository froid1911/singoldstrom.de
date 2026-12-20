import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { App } from '../App';
import { mockApi } from '../test/fixtures';
import type { AreaDetails, PlaceDetails, PlaceSuggestion } from '../api/types';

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

const berlinSuggestion: PlaceSuggestion = { ...berlin, known: false };

const mainstockheim: PlaceDetails = {
  plz: '97320',
  name: 'Buchbrunn',
  displayName: 'Buchbrunn',
  district: null,
  state: 'Bayern',
  latitude: 49.7598,
  longitude: 10.1369,
  isDefault: false,
  dataAvailable: true,
  aliases: ['Albertshofen', 'Großlangheim', 'Mainstockheim', 'Sulzfeld am Main'],
};

const mainstockheimSuggestion: PlaceSuggestion = {
  ...mainstockheim,
  displayName: 'Mainstockheim',
  known: false,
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

const germanyArea: AreaDetails = {
  ...berlinArea,
  key: 'de',
  level: 'country',
  name: 'Deutschland',
  displayName: 'Deutschland',
  state: null,
  plzCount: 10815,
};

const berlinAreaSuggestion: PlaceSuggestion = { ...berlinArea, known: false };

describe('Ortseinstieg und Ortskontext', () => {
  beforeEach(() => {
    window.history.replaceState(null, '', '/');
    window.localStorage.clear();
  });

  afterEach(() => {
    window.history.replaceState(null, '', '/');
  });

  it('offers the place search in the hero on the default place and switches to the chosen place', async () => {
    const user = userEvent.setup();
    mockApi({
      '/api/places/search': { results: [berlinSuggestion] },
      '/api/places/10317': berlin,
    });
    render(<App path="/" />);

    expect(screen.queryByText('Für deinen Ort')).not.toBeInTheDocument();
    expect(screen.queryByText(/Du siehst Daten für/)).not.toBeInTheDocument();
    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    const input = screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' });
    await user.type(input, '10317');
    await user.click(await screen.findByRole('option', { name: /10317/ }));

    expect(await screen.findByText(/Du siehst Daten für/)).toHaveTextContent('Du siehst Daten für Berlin (PLZ 10317).');
    expect(screen.getByRole('button', { name: 'Zurück zu Schwabmünchen' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Berlin erzeugt gerade' })).toBeInTheDocument();
    expect(window.location.search).toBe('?plz=10317');

    await user.click(screen.getByRole('button', { name: 'Zurück zu Schwabmünchen' }));
    expect(screen.queryByText(/Du siehst Daten für/)).not.toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Schwabmünchen erzeugt gerade' })).toBeInTheDocument();
    expect(window.location.search).toBe('');
  });

  it('restores a stored place from the URL, shows the banner and hides the hero entry', async () => {
    window.history.replaceState(null, '', '/?plz=10317');
    mockApi({ '/api/places/10317': berlin });
    render(<App path="/" />);

    expect(await screen.findByText(/Du siehst Daten für/)).toHaveTextContent('Du siehst Daten für Berlin (PLZ 10317).');
    expect(screen.getByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Berlin erzeugt gerade' })).toBeInTheDocument();
  });

  it('shows the matched alias and shared postal code places for Mainstockheim', async () => {
    const user = userEvent.setup();
    mockApi({
      '/api/places/search': { results: [mainstockheimSuggestion] },
      '/api/places/97320': mainstockheim,
    });
    render(<App path="/" />);

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    await user.type(screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' }), 'Mainstockheim');
    const option = await screen.findByRole('option', { name: /97320 Mainstockheim \(Buchbrunn\)/ });
    expect(option).toHaveTextContent('Mainstockheim');
    await user.click(option);

    expect(await screen.findByText(/Du siehst Daten für/)).toHaveTextContent('Du siehst Daten für Buchbrunn (PLZ 97320).');
    expect(screen.getByText(/PLZ 97320 umfasst auch Albertshofen, Großlangheim, Mainstockheim und Sulzfeld am Main/)).toBeInTheDocument();
  });

  it('switches to a whole city from the hero and shows the area banner', async () => {
    const user = userEvent.setup();
    mockApi({
      '/api/places/search': { results: [berlinAreaSuggestion] },
      '/api/areas/stadt-berlin': berlinArea,
    });
    render(<App path="/" />);

    await user.click(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' }));
    const input = screen.getByRole('combobox', { name: 'Ort, Bezirk oder PLZ' });
    await user.type(input, 'berlin');
    await user.click(await screen.findByRole('option', { name: /Stadt Berlin/ }));

    expect(await screen.findByText(/Du siehst Daten für/)).toHaveTextContent('Du siehst Daten für Berlin (ganze Stadt).');
    expect(screen.getByRole('button', { name: 'Ort ändern: Berlin' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Berlin erzeugt gerade' })).toBeInTheDocument();
    expect(window.location.search).toBe('?area=stadt-berlin');
    expect(window.localStorage.getItem('singoldstrom.place')).toBe(
      JSON.stringify({ plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' }),
    );

    await user.click(screen.getByRole('button', { name: 'Zurück zu Schwabmünchen' }));
    expect(screen.queryByText(/Du siehst Daten für/)).not.toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Ort ändern: Schwabmünchen' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Schwabmünchen erzeugt gerade' })).toBeInTheDocument();
    expect(window.location.search).toBe('');
  });

  it('restores Germany from the area URL parameter', async () => {
    window.history.replaceState(null, '', '/?area=de');
    mockApi({ '/api/areas/de': germanyArea });
    render(<App path="/" />);

    expect(await screen.findByText(/Du siehst Daten für/)).toHaveTextContent('Du siehst Daten für Deutschland.');
    expect(screen.getByRole('button', { name: 'Ort ändern: Deutschland' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Deutschland erzeugt gerade' })).toBeInTheDocument();
  });
});
