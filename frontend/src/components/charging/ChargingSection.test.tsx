import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import type { ChargingStations } from '../../api/types';
import { chargingStations } from '../../test/fixtures';
import { ChargingSection } from './ChargingSection';

const mapMock = vi.hoisted(() => ({
  zoom: 18,
  fitBounds: vi.fn(),
  setView: vi.fn(),
  on: vi.fn(),
  off: vi.fn(),
  getZoom(): number {
    return this.zoom;
  },
  getMaxZoom(): number {
    return 18;
  },
}));

vi.mock('react-leaflet', () => ({
  MapContainer: ({
    children,
    center,
    maxBounds,
    preferCanvas,
  }: {
    children: ReactNode;
    center: [number, number];
    maxBounds: [[number, number], [number, number]];
    preferCanvas?: boolean;
  }) => (
    <div
      data-testid="map"
      data-center={center.join(',')}
      data-bounds={JSON.stringify(maxBounds)}
      data-prefer-canvas={String(preferCanvas === true)}
    >
      {children}
    </div>
  ),
  TileLayer: ({ url }: { url: string }) => <div data-testid="tiles" data-url={url} />,
  CircleMarker: ({
    children,
    center,
    eventHandlers,
  }: {
    children: ReactNode;
    center: [number, number];
    eventHandlers: { click: () => void };
  }) => (
    <button type="button" data-testid="marker" data-center={center.join(',')} onClick={eventHandlers.click}>
      {children}
    </button>
  ),
  Popup: ({ children }: { children: ReactNode }) => <div data-testid="popup">{children}</div>,
  Tooltip: ({ children }: { children: ReactNode }) => <span data-testid="cluster-tooltip">{children}</span>,
  useMap: () => mapMock,
}));

const list = (): HTMLElement => screen.getByRole('list', { name: 'Liste der Ladestandorte' });

describe('ChargingSection', () => {
  beforeEach(() => {
    mapMock.zoom = 18;
    mapMock.fitBounds.mockClear();
    mapMock.setView.mockClear();
    mapMock.on.mockClear();
    mapMock.off.mockClear();
  });
  it('shows map and list, served through the own tile proxy', async () => {
    render(<ChargingSection stations={chargingStations} />);

    expect(await screen.findByTestId('tiles')).toHaveAttribute('data-url', '/tiles/{z}/{x}/{y}.png');
    expect(screen.getByTestId('map')).toHaveAttribute('data-center', '48.1789,10.7578');
    expect(screen.getByTestId('map')).toHaveAttribute('data-prefer-canvas', 'true');
    expect(screen.getAllByTestId('marker')).toHaveLength(3);
    expect(within(list()).getAllByRole('listitem')).toHaveLength(3);
    expect(screen.getByText('3 Standorte mit 7 Ladepunkten im Umkreis von 5 km')).toBeInTheDocument();
    expect(within(list()).getByText('600 kW · Schnell')).toBeInTheDocument();
    expect(within(list()).getAllByText('In Betrieb seit 01.07.2024')).toHaveLength(1);
    expect(within(list()).getByText(/1 Ladepunkt · AC Typ 2/)).toBeInTheDocument();
  });

  it('filters by charging type', async () => {
    render(<ChargingSection stations={chargingStations} />);
    await screen.findByTestId('map');

    await userEvent.click(screen.getByRole('button', { name: 'Schnell' }));
    expect(within(list()).getAllByRole('listitem')).toHaveLength(1);
    expect(screen.getByRole('button', { name: 'Schnell' })).toHaveAttribute('aria-pressed', 'true');

    await userEvent.click(screen.getByRole('button', { name: 'Normal' }));
    expect(within(list()).getAllByRole('listitem')).toHaveLength(2);
    expect(within(list()).getAllByText(/kW · Normal/)).toHaveLength(2);
  });

  it('shows clusters instead of blocking a large area', async () => {
    const first = chargingStations.features[0];
    if (first === undefined) {
      throw new Error('fixture missing');
    }
    render(
      <ChargingSection
        stations={{
          ...chargingStations,
          scope: 'area',
          totalStations: 5188,
          truncated: true,
          clustered: true,
          features: [{ ...first, properties: { ...first.properties, clusterCount: 5188 } }],
        }}
      />,
    );

    await screen.findByTestId('map');
    expect(screen.getByText(/Karte zeigt Cluster/)).toHaveTextContent('5.188');
    expect(screen.getByText(/beim Vergrößern werden einzelne Standorte sichtbar/)).toBeInTheDocument();
    expect(screen.queryByRole('list', { name: 'Liste der Ladestandorte' })).not.toBeInTheDocument();
    expect(screen.getByTestId('cluster-tooltip')).toHaveTextContent('5.188');
  });

  it('uses the area wording for smaller areas', async () => {
    render(
      <ChargingSection
        stations={{ ...chargingStations, scope: 'area', totalStations: chargingStations.features.length }}
      />,
    );

    await screen.findByTestId('map');
    expect(screen.getByText('3 Standorte mit 7 Ladepunkten in Schwabmünchen')).toBeInTheDocument();
  });

  it('paginates the list while the map contains all filtered stations', async () => {
    const first = chargingStations.features[0];
    if (first === undefined) {
      throw new Error('fixture missing');
    }
    const manyStations: ChargingStations = {
      ...chargingStations,
      features: Array.from({ length: 55 }, (_, index) => ({
        ...first,
        id: `station-${index}`,
        properties: { ...first.properties, operator: `Betreiber ${index}` },
      })),
    };
    render(<ChargingSection stations={manyStations} />);
    await screen.findByTestId('map');

    expect(screen.getAllByTestId('marker')).toHaveLength(55);
    expect(within(list()).getAllByRole('listitem')).toHaveLength(50);
    const nav = screen.getByRole('navigation', { name: 'Seitennavigation Ladestandorte' });
    expect(within(nav).getByText('Seite 1 von 2')).toBeInTheDocument();
    expect(within(nav).getByRole('button', { name: 'Zurück' })).toBeDisabled();

    // Clicking a marker on a later page jumps the list to that page
    await userEvent.click(screen.getAllByTestId('marker')[54] as HTMLElement);
    expect(within(nav).getByText('Seite 2 von 2')).toBeInTheDocument();
    expect(within(list()).getAllByRole('listitem')).toHaveLength(5);
    expect(within(list()).getByRole('button', { name: /Betreiber 54/ })).toHaveAttribute('aria-pressed', 'true');
    expect(within(nav).getByRole('button', { name: 'Weiter' })).toBeDisabled();

    await userEvent.click(within(nav).getByRole('button', { name: 'Zurück' }));
    expect(within(nav).getByText('Seite 1 von 2')).toBeInTheDocument();
    expect(within(list()).getAllByRole('listitem')).toHaveLength(50);

    // Changing the filter resets the list to the first page
    await userEvent.click(screen.getByRole('button', { name: 'Weiter' }));
    expect(within(nav).getByText('Seite 2 von 2')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Schnell' }));
    expect(within(nav).getByText('Seite 1 von 2')).toBeInTheDocument();
    expect(within(nav).getByRole('button', { name: 'Zurück' })).toBeDisabled();
  });

  it('clusters co-located stations at low zoom and zooms in on click', async () => {
    mapMock.zoom = 10;
    const first = chargingStations.features[0];
    if (first === undefined) {
      throw new Error('fixture missing');
    }
    const duplicate: typeof first = { ...first, id: '900099' };
    const far: typeof first = { ...first, id: '900098', geometry: { type: 'Point', coordinates: [11.5, 48.5] } };
    render(<ChargingSection stations={{ ...chargingStations, scope: 'area', features: [first, duplicate, far] }} />);

    await screen.findByTestId('map');
    expect(screen.getAllByTestId('marker')).toHaveLength(2);
    expect(screen.getByTestId('cluster-tooltip')).toHaveTextContent('2');

    const clusterButton = screen.getByTestId('cluster-tooltip').closest('button');
    expect(clusterButton).not.toBeNull();
    if (clusterButton !== null) {
      await userEvent.click(clusterButton);
    }
    expect(mapMock.setView).toHaveBeenCalledTimes(1);
    const call = mapMock.setView.mock.calls[0] as [[number, number], number] | undefined;
    expect(call?.[0][0]).toBeCloseTo(48.1895, 5);
    expect(call?.[0][1]).toBeCloseTo(10.7651, 5);
    expect(call?.[1]).toBe(12);
  });

  it('fans out stations sharing a coordinate at maximum zoom', async () => {
    const first = chargingStations.features[0];
    if (first === undefined) {
      throw new Error('fixture missing');
    }
    render(<ChargingSection stations={{ ...chargingStations, features: [first, { ...first, id: '900099' }] }} />);

    await screen.findByTestId('map');
    const centers = screen.getAllByTestId('marker').map((marker) => marker.getAttribute('data-center'));
    expect(centers).toHaveLength(2);
    expect(new Set(centers).size).toBe(2);
  });

  it('selects a station from the list or the map', async () => {
    render(<ChargingSection stations={chargingStations} />);
    await screen.findByTestId('map');

    const entries = within(list()).getAllByRole('button');
    await userEvent.click(entries[1] as HTMLElement);
    expect(entries[1]).toHaveAttribute('aria-pressed', 'true');

    await userEvent.click(screen.getAllByTestId('marker')[0] as HTMLElement);
    expect(entries[0]).toHaveAttribute('aria-pressed', 'true');
    expect(entries[1]).toHaveAttribute('aria-pressed', 'false');
  });
});
