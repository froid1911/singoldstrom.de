import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';
import { buildout } from '../../test/fixtures';
import { BuildoutChart } from './BuildoutChart';

describe('BuildoutChart', () => {
  it('shows yearly additions and switches to the total', async () => {
    render(<BuildoutChart years={buildout.years} currentYear={2026} />);

    expect(screen.getByRole('img', { name: /Stärkstes Jahr 2023 mit 3,6 MWp/ })).toBeInTheDocument();
    // 2004 is before the default start year
    expect(screen.queryByRole('cell', { name: '2004' })).not.toBeInTheDocument();
    expect(screen.getByRole('cell', { name: '2026' })).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Gesamt' }));
    expect(screen.getByRole('button', { name: 'Gesamt' })).toHaveAttribute('aria-pressed', 'true');
    expect(screen.getByRole('img', { name: /insgesamt, zuletzt 25,1 MWp/ })).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: 'Ladeleistung' }));
    expect(screen.getByRole('img', { name: /zuletzt 666 kW an 8 Ladepunkten/ })).toBeInTheDocument();
    expect(screen.getByText(/laut Ladesäulenregister/)).toBeInTheDocument();
  });

  it('copes with no data', () => {
    render(<BuildoutChart years={[]} currentYear={2026} />);
    expect(screen.getByRole('img', { name: /Stärkstes Jahr –/ })).toBeInTheDocument();
  });
});
