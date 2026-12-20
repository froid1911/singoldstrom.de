import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { wind } from '../../test/fixtures';
import { WindCard } from './WindCard';

const activeWind = {
  ...wind,
  capacityKw: 12000,
  units: 3,
  nowKw: 3100,
  shareOfCapacity: 0.258,
  consumptionShare: 0.08,
  asOf: '2026-12-17T11:00:00+01:00',
  day: {
    date: '2026-12-17',
    points: [{ time: '2026-12-17T10:00:00+01:00', kw: 2900 }],
    kwhSoFar: 31000,
  },
};

describe('WindCard', () => {
  it('shows the estimated power, share of consumption and the source', () => {
    render(<WindCard data={activeWind} />);

    expect(screen.getByRole('heading', { name: 'Windkraft jetzt' })).toBeInTheDocument();
    expect(screen.getByText('3.100 kW')).toBeInTheDocument();
    expect(screen.getByText(/rund 8,0 % des geschätzten Verbrauchs/)).toBeInTheDocument();
    expect(screen.getByText(/3 Anlagen mit zusammen 12,0 MW/)).toBeInTheDocument();
    expect(screen.getByText(/Stand 11:00 Uhr/)).toBeInTheDocument();
    expect(screen.getByText(/Open-Meteo \(DWD ICON\)/)).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Schätzung aus Windprognose' })).toHaveAttribute('href', '/methodik#wind-live');
  });

  it('uses the singular for one unit and says when no current value exists', () => {
    const { rerender } = render(<WindCard data={{ ...activeWind, units: 1 }} />);
    expect(screen.getByText(/1 Anlage mit zusammen/)).toBeInTheDocument();

    rerender(<WindCard data={{ ...activeWind, nowKw: null, shareOfCapacity: null, consumptionShare: null }} />);
    expect(screen.getByText('keine aktuellen Daten')).toBeInTheDocument();
    expect(screen.getByText(/Letzter Windwert: .*11:00 Uhr/)).toBeInTheDocument();
  });

  it('renders nothing without wind units', () => {
    const { container } = render(<WindCard data={wind} />);
    expect(container).toBeEmptyDOMElement();
  });

  it('leaves out the consumption sentence when the share is unknown', () => {
    render(<WindCard data={{ ...activeWind, consumptionShare: null }} />);
    expect(screen.getByText('3.100 kW')).toBeInTheDocument();
    expect(screen.queryByText(/des geschätzten Verbrauchs/)).not.toBeInTheDocument();
  });
});
