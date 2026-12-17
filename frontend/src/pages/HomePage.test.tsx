import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { mockApi } from '../test/fixtures';
import { HomePage } from './HomePage';

describe('HomePage', () => {
  it('renders the dashboard from the API', async () => {
    mockApi();
    render(<HomePage />);

    expect(await screen.findByTestId('live-kw')).toHaveTextContent('8.412');
    expect(await screen.findByRole('img', { name: /Tagesverlauf|PV-Erzeugung heute/ })).toBeInTheDocument();
    expect(await screen.findByText('Installierte PV-Leistung')).toBeInTheDocument();
    expect(screen.getByText('25,1 MWp')).toBeInTheDocument();
    expect(await screen.findByRole('heading', { name: 'PV-Ausbau' })).toBeInTheDocument();
    expect(await screen.findByRole('heading', { name: 'Wer erzeugt den Strom?' })).toBeInTheDocument();
  });

  it('shows loading and error states', async () => {
    mockApi({}, ['/api/summary', '/api/generation', '/api/buildout', '/api/segments']);
    render(<HomePage />);

    expect(screen.getAllByRole('status').length).toBeGreaterThan(0);
    expect(await screen.findByText('Live-Schätzung konnte nicht geladen werden.')).toBeInTheDocument();
    expect(await screen.findByText('Tagesverlauf konnte nicht geladen werden.')).toBeInTheDocument();
    expect(await screen.findByText('Nutzungsbereiche konnte nicht geladen werden.')).toBeInTheDocument();
    expect(await screen.findByText('PV-Ausbau konnte nicht geladen werden.')).toBeInTheDocument();
  });
});
