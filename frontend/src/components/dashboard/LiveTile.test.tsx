import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { summary } from '../../test/fixtures';
import { LiveTile } from './LiveTile';

describe('LiveTile', () => {
  it('shows the current estimate and the day tiles', () => {
    render(<LiveTile live={summary.live} />);

    expect(screen.getByRole('heading', { name: 'Schwabmünchen erzeugt gerade' })).toBeInTheDocument();
    expect(screen.getByTestId('live-kw')).toHaveTextContent('8.412kW');
    expect(screen.getByText(/Stand 12:00 Uhr/)).toBeInTheDocument();
    expect(screen.getByText('21,0 MWh')).toBeInTheDocument();
    expect(screen.getByText('+200 % zu gestern')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Jetzt grün laden' })).toHaveAttribute('href', '#ladesaeulen');
  });

  it('handles missing data', () => {
    render(<LiveTile live={{ ...summary.live, timestamp: null, yesterdayKwh: 0, todayKwhForecast: 0, greenCharging: false }} />);
    expect(screen.queryByRole('link', { name: 'Jetzt grün laden' })).not.toBeInTheDocument();

    expect(screen.queryByText(/Stand/)).not.toBeInTheDocument();
    expect(screen.queryByText(/zu gestern/)).not.toBeInTheDocument();
  });

  it('shows a decline as negative delta', () => {
    render(<LiveTile live={{ ...summary.live, todayKwhForecast: 8000 }} />);
    expect(screen.getByText('−50 % zu gestern')).toBeInTheDocument();
  });
});
