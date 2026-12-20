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

  it('renders nothing without consumption data', async () => {
    mockApi({ '/api/meta': { ...meta, assumptions: { ...meta.assumptions, consumption: null } } });
    const { container } = render(<ConsumptionSource />);
    expect(container).toBeEmptyDOMElement();
  });
});
