import { render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { App } from '../App';
import { mockApi } from '../test/fixtures';

describe('DataPage', () => {
  it('lists every file with download link, sources and licence', async () => {
    mockApi();
    render(<App path="/daten" />);
    expect(document.title).toBe('Daten – Singoldstrom');
    for (const name of ['tagesertraege', 'zubau', 'nutzungsbereiche', 'e-auto-anteil']) {
      expect(screen.getByRole('link', { name: new RegExp(`${name}\\.csv`) })).toHaveAttribute('href', `/api/data/${name}.csv`);
    }
    expect((await screen.findAllByText(/CC BY 4\.0/)).length).toBeGreaterThan(0);
    expect((await screen.findAllByText(/DL-DE-BY-2\.0/)).length).toBeGreaterThan(0);
    expect(screen.getByText(/keine einzelnen Anlagen/i)).toBeInTheDocument();
  });

  it('keeps the selected place in export links and licence', async () => {
    window.history.replaceState(null, '', '/daten?area=stadt-hamburg');
    mockApi({
      '/api/areas/stadt-hamburg': {
        kind: 'area',
        key: 'stadt-hamburg',
        level: 'city',
        name: 'Hamburg',
        displayName: 'Hamburg',
        district: null,
        state: 'Hamburg',
        latitude: 53.55,
        longitude: 10,
        isDefault: false,
        plzCount: 100,
        dataAvailable: true,
      },
    });
    render(<App path="/daten" />);
    expect(await screen.findByText(/Du siehst Daten für/)).toHaveTextContent('Hamburg');
    for (const name of ['tagesertraege', 'zubau', 'nutzungsbereiche', 'e-auto-anteil']) {
      expect(screen.getByRole('link', { name: new RegExp(`${name}\\.csv`) })).toHaveAttribute(
        'href',
        `/api/data/${name}.csv?area=stadt-hamburg`,
      );
    }
    expect(await screen.findByText(/auf Hamburg gefiltert/)).toBeInTheDocument();
  });

  afterEach(() => {
    window.history.replaceState(null, '', '/');
  });
});
