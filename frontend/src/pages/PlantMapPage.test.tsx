import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { App } from '../App';
import { mockApi, plants } from '../test/fixtures';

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
  MapContainer: ({ children, center }: { children: ReactNode; center: [number, number] }) => (
    <div data-testid="map" data-center={center.join(',')}>
      {children}
    </div>
  ),
  TileLayer: ({ url }: { url: string }) => <div data-testid="tiles" data-url={url} />,
  CircleMarker: ({
    children,
    radius,
    pathOptions,
    eventHandlers,
  }: {
    children: ReactNode;
    radius: number;
    pathOptions: { fillColor: string };
    eventHandlers?: { click: () => void };
  }) => (
    <button type="button" data-testid="marker" data-radius={radius} data-color={pathOptions.fillColor} onClick={eventHandlers?.click}>
      {children}
    </button>
  ),
  Popup: ({ children }: { children: ReactNode }) => <div data-testid="popup">{children}</div>,
  Tooltip: ({ children }: { children: ReactNode }) => <span data-testid="cluster-tooltip">{children}</span>,
  useMap: () => mapMock,
}));

const list = (): HTMLElement => screen.getByRole('list', { name: 'Einzeln gezeigte Anlagen' });

describe('PlantMapPage', () => {
  beforeEach(() => {
    mapMock.zoom = 18;
    mapMock.fitBounds.mockClear();
    mapMock.setView.mockClear();
    mapMock.on.mockClear();
    mapMock.off.mockClear();
  });
  it('shows all layers, the plants and the charging stations on the own tiles', async () => {
    mockApi();
    render(<App path="/karte" />);

    expect(document.title).toBe('Anlagenkarte – Singoldstrom');
    expect(screen.getByRole('heading', { level: 1, name: 'Anlagenkarte' })).toBeInTheDocument();
    expect(await screen.findByTestId('tiles')).toHaveAttribute('data-url', '/tiles/{z}/{x}/{y}.png');
    expect(screen.getByTestId('map')).toHaveAttribute('data-center', '48.1789,10.7578');
    // 4 plants + 3 charging stations
    expect(screen.getAllByTestId('marker')).toHaveLength(7);
    const layers = screen.getByRole('group', { name: 'Ebenen' });
    for (const label of ['PV-Dach (Gewerbe und Kommune)', 'PV-Freifläche', 'Wasserkraft', 'Batteriespeicher', 'Ladesäulen']) {
      expect(within(layers).getByRole('checkbox', { name: new RegExp(label.replace(/[()]/g, '.')) })).toBeChecked();
    }
    expect(within(list()).getAllByRole('listitem')).toHaveLength(4);
  });

  it('shows type, capacity, start, operator only for organisations and the register link', async () => {
    mockApi();
    render(<App path="/karte" />);
    const items = within(await screen.findByRole('list', { name: 'Einzeln gezeigte Anlagen' })).getAllByRole('listitem');

    // Largest first by the API order: ground-mounted 400 kW
    expect(items[0]).toHaveTextContent('PV-Freifläche');
    expect(items[0]).toHaveTextContent('400 kW');
    expect(items[0]).toHaveTextContent('Betreiber: privat');
    expect(items[0]).toHaveTextContent('In Betrieb seit Mai 2022');
    expect(items[1]).toHaveTextContent('Stadt Schwabmünchen');
    expect(items[1]).toHaveTextContent('Anlage der Kommune');
    const storage = items[3] as HTMLElement;
    expect(storage).toHaveTextContent('Batteriespeicher');
    expect(storage).toHaveTextContent('500 kWh nutzbar');
    expect(storage).toHaveTextContent('250 kW');
    expect(within(storage).getByRole('link', { name: /Marktstammdatenregister/ })).toHaveAttribute('href', plants.features[3]?.properties.unitUrl);
  });

  it('switches layers on and off', async () => {
    mockApi();
    render(<App path="/karte" />);
    await screen.findByTestId('map');

    await userEvent.click(screen.getByRole('checkbox', { name: /Ladesäulen/ }));
    expect(screen.getAllByTestId('marker')).toHaveLength(4);
    await userEvent.click(screen.getByRole('checkbox', { name: /Wasserkraft/ }));
    expect(screen.getAllByTestId('marker')).toHaveLength(3);
    expect(within(list()).getAllByRole('listitem')).toHaveLength(3);
    expect(screen.getByRole('checkbox', { name: /Wasserkraft/ })).not.toBeChecked();
  });

  it('sizes circles by capacity and colours them per layer', async () => {
    mockApi();
    render(<App path="/karte" />);
    const markers = await screen.findAllByTestId('marker');
    const radius = (index: number): number => Number(markers[index]?.getAttribute('data-radius'));

    // 400 kW is larger than 120 kW
    expect(radius(0)).toBeGreaterThan(radius(1));
    expect(new Set(markers.slice(0, 4).map((marker) => marker.getAttribute('data-color'))).size).toBe(4);
  });

  it('explains the aggregate and the privacy rule and names the source', async () => {
    mockApi();
    render(<App path="/karte" />);

    expect(await screen.findByText(/Zusammengefasst für Schwabmünchen/)).toHaveTextContent(
      '1.980 weitere Solaranlagen mit 18,2 MWp, 902 Batteriespeicher mit 9,8 MWh und 3 Wasserkraftanlagen mit 62 kW',
    );
    expect(
      screen.getByText(
        'Private Dachanlagen natürlicher Personen und kleinere Anlagen zeigen wir aus Datenschutzgründen nicht einzeln, sondern nur zusammengefasst für Schwabmünchen; bei Städten und Bezirken erscheinen höchstens die 250 größten sichtbaren Einzelanlagen.',
      ),
    ).toBeInTheDocument();
    expect(screen.getByText(/Marktstammdatenregister, Bundesnetzagentur/)).toBeInTheDocument();
  });

  it('clusters plants and charging stations at low zoom and zooms into the cluster', async () => {
    mapMock.zoom = 8;
    mockApi();
    render(<App path="/karte" />);

    await screen.findByTestId('tiles');
    expect(screen.getAllByTestId('marker')).toHaveLength(1);
    expect(screen.getByTestId('cluster-tooltip')).toHaveTextContent('7');
    await userEvent.click(screen.getByTestId('marker'));
    expect(mapMock.fitBounds).toHaveBeenCalledTimes(1);
  });

  it('shows an error when the plants cannot be loaded', async () => {
    mockApi({}, ['/api/plants']);
    render(<App path="/karte" />);
    expect(await screen.findByRole('alert')).toHaveTextContent('Die Anlagenkarte konnte nicht geladen werden.');
  });
});
