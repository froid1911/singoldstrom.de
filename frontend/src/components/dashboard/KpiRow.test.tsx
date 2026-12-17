import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { summary } from '../../test/fixtures';
import { KpiRow, summaryKpis } from './KpiRow';

describe('KpiRow', () => {
  it('shows installed capacity, units and storage with this year’s additions', () => {
    render(<KpiRow kpis={summaryKpis(summary)} />);

    expect(screen.getByText('25,1 MWp')).toBeInTheDocument();
    expect(screen.getByText('+2,4 MWp in 2026')).toBeInTheDocument();
    expect(screen.getByText('2.045')).toBeInTheDocument();
    expect(screen.getByText('26,0 MWh')).toBeInTheDocument();
    expect(screen.getByText('Öffentliche Ladepunkte')).toBeInTheDocument();
    expect(screen.getByText('+2 in 2026, davon 4 schnell')).toBeInTheDocument();
  });
});
