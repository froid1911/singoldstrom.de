import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';
import { App } from '../App';
import { mockApi, scenario } from '../test/fixtures';

describe('ScenarioPage', () => {
  it('starts with today and reacts to the presets', async () => {
    mockApi();
    render(<App path="/szenario" />);

    expect(document.title).toBe('Gedankenspiel: mehr Sonne, mehr Speicher – Singoldstrom');
    expect(await screen.findByText('Gedankenspiel, keine Prognose')).toBeInTheDocument();
    const covered = screen.getByTestId('scenario-covered');
    const before = covered.textContent;
    expect(before).toBe(screen.getByTestId('today-covered').textContent);

    await userEvent.click(screen.getByRole('button', { name: 'Doppelt so viel PV' }));
    expect(screen.getByLabelText(/Zusätzliche PV/)).toHaveValue('100');
    expect(screen.getByTestId('scenario-covered').textContent).not.toBe(before);

    await userEvent.click(screen.getByRole('button', { name: 'Jede Anlage mit Speicher' }));
    // (2045 − 898) × 26.000 kWh ÷ 898 ≈ 33 MWh extra
    expect(screen.getByLabelText(/Zusätzlicher Speicher/)).toHaveValue('33');
    expect(screen.getByLabelText(/Zusätzliche PV/)).toHaveValue('0');

    await userEvent.click(screen.getByRole('button', { name: 'Heute' }));
    expect(screen.getByTestId('scenario-covered').textContent).toBe(before);
    expect(screen.getByText(/ein gemeinsamer Speicher/)).toBeInTheDocument();
    expect(screen.getByRole('table', { name: /Deckung je Monat/ })).toBeInTheDocument();
  });

  it('lets users set annual consumption when no local value is stored', async () => {
    mockApi({
      '/api/scenario': {
        ...scenario,
        consumptionKw: new Array<number>(48).fill(114),
        consumptionMwh: 1000,
        consumptionSource: 'missing',
      },
    });
    render(<App path="/szenario" />);

    expect(await screen.findByText(/kein lokaler Stromverbrauch hinterlegt/)).toBeInTheDocument();
    expect(screen.getByTestId('scenario-covered')).toHaveTextContent('–');
    expect(screen.queryByRole('table', { name: /Deckung je Monat/ })).not.toBeInTheDocument();

    const input = screen.getByLabelText('Jahresverbrauch der Stadt (GWh)');
    await userEvent.type(input, '1000');
    expect(screen.getByTestId('scenario-covered')).not.toHaveTextContent('–');
    expect(screen.getByRole('table', { name: /Deckung je Monat/ })).toBeInTheDocument();
  });

  it('says honestly when the reference year is not set up yet', async () => {
    const fetchMock = mockApi();
    fetchMock.mockImplementation(() => Promise.resolve(new Response('{"error":"missing"}', { status: 503 })));
    render(<App path="/szenario" />);

    expect(await screen.findByText(/Das Gedankenspiel ist noch nicht eingerichtet/)).toBeInTheDocument();
  });

  it('explains other errors as temporary', async () => {
    mockApi({}, ['/api/scenario']);
    render(<App path="/szenario" />);

    expect(await screen.findByText(/Das Gedankenspiel ist gerade nicht verfügbar/)).toBeInTheDocument();
  });
});
