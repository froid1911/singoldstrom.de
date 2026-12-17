import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';
import { chargingStations } from '../../test/fixtures';
import { ChargingSection } from './ChargingSection';

vi.mock('react-leaflet', () => ({
  MapContainer: ({ children }: { children: ReactNode }) => <div data-testid="map">{children}</div>,
  TileLayer: ({ url }: { url: string }) => <div data-testid="tiles" data-url={url} />,
  CircleMarker: ({ children, eventHandlers }: { children: ReactNode; eventHandlers: { click: () => void } }) => (
    <button type="button" data-testid="marker" onClick={eventHandlers.click}>
      {children}
    </button>
  ),
  Popup: ({ children }: { children: ReactNode }) => <div data-testid="popup">{children}</div>,
}));

const list = (): HTMLElement => screen.getByRole('list', { name: 'Liste der Ladestandorte' });

describe('ChargingSection', () => {
  it('shows map and list, served through the own tile proxy', async () => {
    render(<ChargingSection stations={chargingStations} />);

    expect(await screen.findByTestId('tiles')).toHaveAttribute('data-url', '/tiles/{z}/{x}/{y}.png');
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
