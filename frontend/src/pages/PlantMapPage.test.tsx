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
  MapContainer: ({ children, bounds }: { children: ReactNode; bounds?: unknown }) => (
    <div data-testid="map" data-bounds={JSON.stringify(bounds ?? null)}>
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
    // 6 plants + 3 charging stations
    expect(screen.getAllByTestId('marker')).toHaveLength(9);
    const layers = screen.getByRole('group', { name: 'Ebenen' });
    for (const label of [
      'PV-Dach (Gewerbe und Kommune)',
      'PV-Freifläche',
      'Wasserkraft',
      'Kraft-Wärme-Kopplung (Biomasse, Biogas, Klärgas)',
      'Kraft-Wärme-Kopplung (Erdgas)',
      'Windkraft',
      'Batteriespeicher',
      'Ladesäulen',
    ]) {
      expect(within(layers).getByRole('checkbox', { name: new RegExp(label.replace(/[()]/g, '.')) })).toBeChecked();
    }
    expect(within(list()).getAllByRole('listitem')).toHaveLength(6);
  });

  it('shows biomass and combined heat and power units of organisations', async () => {
    mockApi();
    render(<App path="/karte" />);
    const items = within(await screen.findByRole('list', { name: 'Einzeln gezeigte Anlagen' })).getAllByRole('listitem');

    expect(items[4]).toHaveTextContent('Kraft-Wärme-Kopplung (Erdgas)');
    expect(items[4]).toHaveTextContent('600 kW');
    expect(items[4]).toHaveTextContent('Energieträger: Erdgas, nicht erneuerbar');
    expect(items[4]).toHaveTextContent(
      'Installierte Leistung, kein Live-Wert. Erzeugt vor allem Strom und Wärme für den Eigenbedarf von Betrieben und Einrichtungen.',
    );
    expect(items[4]).toHaveTextContent('Betreiber: Fiktiv Wärme GmbH');
    expect(items[5]).toHaveTextContent('Kraft-Wärme-Kopplung (erneuerbar)');
    expect(items[5]).toHaveTextContent('50 kW');
    expect(items[5]).toHaveTextContent('Energieträger: Klärgas, erneuerbar');
    expect(items[5]).not.toHaveTextContent('Eigenbedarf');
    expect(items[0]).not.toHaveTextContent('Energieträger');
    expect(screen.getByRole('checkbox', { name: /Kraft-Wärme-Kopplung \(Biomasse, Biogas, Klärgas\) \(1\)/ })).toBeChecked();
    expect(screen.getByRole('checkbox', { name: /Windkraft \(0\)/ })).toBeChecked();

    await userEvent.click(screen.getByRole('checkbox', { name: /Kraft-Wärme-Kopplung \(Erdgas\)/ }));
    expect(within(list()).getAllByRole('listitem')).toHaveLength(5);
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
    expect(storage).toHaveTextContent(`MaStR-Nr. ${plants.features[3]?.id}`);
    expect(within(storage).queryByRole('link')).toBeNull();
  });

  it('switches layers on and off', async () => {
    mockApi();
    render(<App path="/karte" />);
    await screen.findByTestId('map');

    await userEvent.click(screen.getByRole('checkbox', { name: /Ladesäulen/ }));
    expect(screen.getAllByTestId('marker')).toHaveLength(6);
    await userEvent.click(screen.getByRole('checkbox', { name: /Wasserkraft/ }));
    expect(screen.getAllByTestId('marker')).toHaveLength(5);
    expect(within(list()).getAllByRole('listitem')).toHaveLength(5);
    expect(screen.getByRole('checkbox', { name: /Wasserkraft/ })).not.toBeChecked();
  });

  it('keeps layer controls and the map visible when all layers are unchecked', async () => {
    mockApi();
    render(<App path="/karte" />);
    await screen.findByTestId('map');

    while (
      within(screen.getByRole('group', { name: 'Ebenen' }))
        .getAllByRole('checkbox')
        .some((checkbox) => (checkbox as HTMLInputElement).checked)
    ) {
      const checked = within(screen.getByRole('group', { name: 'Ebenen' }))
        .getAllByRole('checkbox')
        .find((checkbox) => (checkbox as HTMLInputElement).checked);
      if (!checked) {
        break;
      }
      await userEvent.click(checked);
    }

    expect(screen.getByRole('group', { name: 'Ebenen' })).toBeInTheDocument();
    expect(screen.getByTestId('map')).toBeInTheDocument();
    expect(screen.queryByText(/werden keine einzelnen Anlagen gezeigt/)).not.toBeInTheDocument();

    await userEvent.click(screen.getByRole('checkbox', { name: /Wasserkraft/ }));
    expect(screen.getAllByTestId('marker')).toHaveLength(1);
  });

  it('sizes circles by capacity and colours them per layer', async () => {
    mockApi();
    render(<App path="/karte" />);
    const markers = await screen.findAllByTestId('marker');
    const radius = (index: number): number => Number(markers[index]?.getAttribute('data-radius'));

    // 400 kW is larger than 120 kW
    expect(radius(0)).toBeGreaterThan(radius(1));
    // Six plants of six kinds: six colours
    expect(new Set(markers.slice(0, 6).map((marker) => marker.getAttribute('data-color'))).size).toBe(6);
  });

  it('explains the aggregate and the privacy rule and names the source', async () => {
    mockApi();
    render(<App path="/karte" />);

    expect(await screen.findByText(/Zusammengefasst für Schwabmünchen/)).toHaveTextContent(
      '1.980 weitere Solaranlagen mit 18,2 MWp, 902 Batteriespeicher mit 9,8 MWh, 3 Wasserkraftanlagen mit 62 kW und 18 weitere Anlagen mit Kraft-Wärme-Kopplung mit 4.330 kW',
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
    expect(screen.getByTestId('cluster-tooltip')).toHaveTextContent('9');
    await userEvent.click(screen.getByTestId('marker'));
    expect(mapMock.fitBounds).toHaveBeenCalledTimes(1);
  });

  it('counts few other generation units without their capacity', async () => {
    mockApi({ '/api/plants': { ...plants, aggregate: { ...plants.aggregate, generation: { units: 2, kw: null } } } });
    render(<App path="/karte" />);

    const text = await screen.findByText(/Zusammengefasst für Schwabmünchen/);
    expect(text).toHaveTextContent('und 2 weitere Anlagen mit Kraft-Wärme-Kopplung.');
    expect(text).not.toHaveTextContent('Biomasseanlagen mit');
  });

  it('leaves the other generation units out when there are none', async () => {
    mockApi({ '/api/plants': { ...plants, aggregate: { ...plants.aggregate, generation: { units: 0, kw: null } } } });
    render(<App path="/karte" />);

    expect(await screen.findByText(/Zusammengefasst für Schwabmünchen/)).toHaveTextContent('und 3 Wasserkraftanlagen mit 62 kW.');
  });

  it('shows an error when the plants cannot be loaded', async () => {
    mockApi({}, ['/api/plants']);
    render(<App path="/karte" />);
    expect(await screen.findByRole('alert')).toHaveTextContent('Die Anlagenkarte konnte nicht geladen werden.');
  });

  it('fits the map to all plants and charging stations instead of a fixed zoom', async () => {
    mockApi();
    render(<App path="/karte" />);
    const map = await screen.findByTestId('map');
    const bounds = JSON.parse(map.getAttribute('data-bounds') ?? 'null') as [[number, number], [number, number]] | null;

    expect(bounds).not.toBeNull();
    // The hydropower plant (48.1801, 10.7522) lies inside
    expect(bounds?.[0][0]).toBeLessThanOrEqual(48.1801);
    expect(bounds?.[1][0]).toBeGreaterThanOrEqual(48.1801);
    expect(bounds?.[0][1]).toBeLessThanOrEqual(10.7522);
  });
});
