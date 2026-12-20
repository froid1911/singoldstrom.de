import { render, screen, within } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import type { MapCenter } from '../api/types';
import { PlaceProvider } from '../place/PlaceContext';
import { chargingStations, mockApi } from '../test/fixtures';
import { ChargingPage } from './ChargingPage';

vi.mock('../components/charging/StationMap', () => ({
  default: ({ center }: { center: MapCenter }) => <div data-testid="map" data-center={`${center.latitude},${center.longitude}`} />,
}));

describe('ChargingPage', () => {
  it('shows key figures, map and list', async () => {
    mockApi();
    render(<ChargingPage />);

    expect(screen.getByRole('heading', { level: 1, name: 'Ladesäulen in Schwabmünchen' })).toBeInTheDocument();
    const figures = await screen.findByRole('region', { name: 'Kennzahlen' });
    expect(within(figures).getByText('Standorte').nextElementSibling).toHaveTextContent('3');
    expect(within(figures).getByText('Ladepunkte').nextElementSibling).toHaveTextContent('7');
    expect(within(figures).getByText('Schnellladepunkte').nextElementSibling).toHaveTextContent('4');
    expect(within(figures).getByText('57 % aller Ladepunkte')).toBeInTheDocument();
    expect(await screen.findByTestId('map')).toHaveAttribute('data-center', '48.1789,10.7578');
    expect(screen.getByRole('list', { name: 'Liste der Ladestandorte' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Beste Zeit für Strom' })).toHaveAttribute('href', '/#beste-zeit');
    expect(await screen.findByText('8,2 % der Pkw in Schwabmünchen fahren elektrisch, Anfang 2023 waren es 3,7 %.')).toBeInTheDocument();
    expect(await screen.findByRole('heading', { name: 'Ladepunkte im Zeitverlauf' })).toBeInTheDocument();
  });

  it('centres the map on the selected place', async () => {
    mockApi({
      '/api/charging-stations': { ...chargingStations, center: { latitude: 52.4979, longitude: 13.4907 } },
    });
    render(<ChargingPage />);

    expect(await screen.findByTestId('map')).toHaveAttribute('data-center', '52.4979,13.4907');
  });

  it('shows loading and error states', async () => {
    mockApi({}, ['/api/charging-stations']);
    render(<ChargingPage />);

    expect(screen.getByRole('status')).toBeInTheDocument();
    expect(await screen.findByText('Ladesäulen konnte nicht geladen werden.')).toBeInTheDocument();
    expect(screen.queryByRole('region', { name: 'Kennzahlen' })).not.toBeInTheDocument();
  });

  it('uses area wording and handles truncated station lists', async () => {
    window.history.replaceState(null, '', '/?area=de');
    mockApi({
      '/api/areas/de': {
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
      },
      '/api/charging-stations': {
        ...chargingStations,
        scope: 'area',
        summary: { stationCount: 5188, chargePointCount: 7976, fastChargePointCount: 1458 },
        totalStations: 5188,
        truncated: true,
        features: [],
      },
    });
    render(
      <PlaceProvider>
        <ChargingPage />
      </PlaceProvider>,
    );

    expect(await screen.findByRole('heading', { level: 1, name: 'Ladesäulen in Deutschland' })).toBeInTheDocument();
    expect(screen.getByText(/Alle öffentlichen Ladepunkte im gewählten Gebiet/)).toBeInTheDocument();
    const figures = await screen.findByRole('region', { name: 'Kennzahlen' });
    expect(within(figures).getByText('im gewählten Gebiet')).toBeInTheDocument();
    expect(within(figures).getByText('Standorte').nextElementSibling).toHaveTextContent('5.188');
    expect(within(figures).getByText('Ladepunkte').nextElementSibling).toHaveTextContent('7.976');
    expect(within(figures).getByText('Schnellladepunkte').nextElementSibling).toHaveTextContent('1.458');
    expect(await screen.findByText(/Karte zeigt Cluster/)).toBeInTheDocument();
    expect(await screen.findByTestId('map')).toBeInTheDocument();
    expect(screen.queryByRole('list', { name: 'Liste der Ladestandorte' })).not.toBeInTheDocument();
    window.history.replaceState(null, '', '/');
  });
});
