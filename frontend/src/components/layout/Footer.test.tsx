import { render, screen } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';
import { mockApi } from '../../test/fixtures';
import { Footer } from './Footer';

const sourceText = () => screen.getByText('Quellen').closest('div');

describe('Footer', () => {
  beforeEach(() => {
    mockApi();
  });

  it('shows the data status when given', async () => {
    render(<Footer dataStatus="MaStR-Stand: 14.12.2026" />);
    expect(screen.getByTestId('data-status')).toHaveTextContent('MaStR-Stand: 14.12.2026');
    await screen.findByText(/Marktstammdatenregister/);
  });

  it('lists all sources from the API catalog', async () => {
    render(
      <Footer
        consumptionSource={
          <li>
            Stromverbrauch: Energienutzungsplan Lech-Wertach,{' '}
            <a href="https://www.bdew.de/energie/standardlastprofile-strom/">BDEW</a>
          </li>
        }
      />,
    );
    for (const source of [/Marktstammdatenregister/, /Ladesäulenregister/, /Open-Meteo\.com/, /BDEW/]) {
      expect(await screen.findAllByText(source)).not.toHaveLength(0);
    }
    expect(screen.getByText(/EUMETSAT LSA SAF/)).toBeInTheDocument();
    expect(screen.getByText(/Energienutzungsplan Lech-Wertach/)).toBeInTheDocument();
    expect(screen.queryByTestId('data-status')).not.toBeInTheDocument();
  });

  it('credits the KBA for the electric car share', async () => {
    render(<Footer />);
    const kba = (await screen.findByText(/Pkw mit Elektroantrieb \(Gemeinden\)/)).closest('li');
    expect(kba).toHaveTextContent('Kraftfahrt-Bundesamt');
    expect(kba).toHaveTextContent('DL-DE-BY-2.0');
  });

  it('names the sources of prices and renewable share', async () => {
    render(<Footer />);
    expect(await screen.findByText(/Börsenstrompreise und Erneuerbaren-Anteil/)).toBeInTheDocument();
    expect(screen.getAllByText(/Energy-Charts/).length).toBeGreaterThan(0);
  });

  it('marks the register data as changed and shows licence metadata', async () => {
    render(<Footer />);
    const links = await screen.findAllByRole('link', { name: 'Bundesnetzagentur' });
    expect(links.some((link) => link.closest('li')?.textContent?.includes('Marktstammdatenregister'))).toBe(true);
    expect(links.some((link) => link.closest('li')?.textContent?.includes('Ladesäulenregister'))).toBe(true);
    const mastr = links.find((link) => link.closest('li')?.textContent?.includes('Marktstammdatenregister'));
    expect(mastr?.closest('li')).toHaveTextContent('Daten verändert');
    expect(sourceText()).toHaveTextContent('CC BY 4.0');
  });

  it('lists extra sources when given', async () => {
    render(<Footer extraSources={<li>CO₂-Faktor: Umweltbundesamt</li>} />);
    expect(await screen.findByText('CO₂-Faktor: Umweltbundesamt')).toBeInTheDocument();
  });

  it('links the status page', async () => {
    render(<Footer />);
    expect(await screen.findByRole('link', { name: 'Status' })).toHaveAttribute('href', '/status');
  });

  it('links the data downloads', async () => {
    render(<Footer />);
    expect(await screen.findByRole('link', { name: 'Daten' })).toHaveAttribute('href', '/daten');
  });

  it('no longer links an easy language page', async () => {
    render(<Footer />);
    await screen.findByText(/Marktstammdatenregister/);
    expect(screen.queryByRole('link', { name: 'Leichte Sprache' })).not.toBeInTheDocument();
  });

  it('links the year review', async () => {
    render(<Footer />);
    expect(await screen.findByRole('link', { name: 'Jahresrückblick' })).toHaveAttribute('href', '/rueckblick');
  });

  it('shows the Open-Meteo source from the API catalog', async () => {
    render(<Footer />);
    expect((await screen.findAllByText(/Open-Meteo/)).length).toBeGreaterThan(0);
  });

  it('links the plant map', async () => {
    render(<Footer />);
    expect(await screen.findByRole('link', { name: 'Anlagenkarte' })).toHaveAttribute('href', '/karte');
  });
});
