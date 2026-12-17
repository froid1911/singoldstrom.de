import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';
import { segments } from '../../test/fixtures';
import { SegmentTable } from './SegmentTable';

const firstRow = (): string => within(screen.getAllByRole('row')[1] as HTMLElement).getByRole('rowheader').textContent ?? '';

describe('SegmentTable', () => {
  it('lists usage segments sorted by capacity and mentions balcony units', () => {
    render(<SegmentTable segments={segments} />);

    expect(firstRow()).toBe('Haushalte');
    expect(screen.getByText(/293 Balkonkraftwerke mit zusammen 308 kWp/)).toBeInTheDocument();
  });

  it('sorts by column', async () => {
    render(<SegmentTable segments={segments} />);

    await userEvent.click(screen.getByRole('button', { name: /Bereich/ }));
    expect(firstRow()).toBe('Gewerbe, Handel, Dienstleistung');
    expect(screen.getByRole('columnheader', { name: /Bereich/ })).toHaveAttribute('aria-sort', 'ascending');

    await userEvent.click(screen.getByRole('button', { name: /Bereich/ }));
    expect(firstRow()).toBe('Öffentliche Gebäude');

    await userEvent.click(screen.getByRole('button', { name: /Anlagen/ }));
    expect(firstRow()).toBe('Haushalte');
    await userEvent.click(screen.getByRole('button', { name: /Anlagen/ }));
    expect(firstRow()).toBe('Öffentliche Gebäude');
  });

  it('works without balcony data and with unknown keys', () => {
    render(<SegmentTable segments={{ ...segments, usage: [{ key: 'mystery', kwp: 1, units: 1, share: 1 }], location: [] }} />);
    expect(firstRow()).toBe('mystery');
    expect(screen.queryByText(/Balkonkraftwerke/)).not.toBeInTheDocument();
  });
});
