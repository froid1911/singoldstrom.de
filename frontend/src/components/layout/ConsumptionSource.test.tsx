import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { meta, mockApi } from '../../test/fixtures';
import { ConsumptionSource } from './ConsumptionSource';

describe('ConsumptionSource', () => {
  it('shows the current place consumption source and quality', async () => {
    mockApi();
    render(
      <ul>
        <ConsumptionSource />
      </ul>,
    );

    const row = await screen.findByText(/Stromverbrauch:/);
    expect(row).toHaveTextContent('Energienutzungsplan Lech-Wertach');
    expect(row).toHaveTextContent('Lokale Angabe');
    expect(screen.getByRole('link', { name: 'Energienutzungsplan Lech-Wertach' })).toHaveAttribute(
      'href',
      meta.assumptions.consumption!.sourceUrl,
    );
  });

  it('renders a neutral line without consumption data', async () => {
    mockApi({ '/api/meta': { ...meta, assumptions: { ...meta.assumptions, consumption: null } } });
    render(
      <ul>
        <ConsumptionSource />
      </ul>,
    );
    expect(await screen.findByText(/keine Quelle verfügbar/)).toBeInTheDocument();
    expect(screen.queryByText(/Energienutzungsplan Lech-Wertach/)).not.toBeInTheDocument();
  });
});
