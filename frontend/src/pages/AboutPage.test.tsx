import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { clearApiCache } from '../hooks/useApi';
import { balcony, heatPump, meta, mockApi } from '../test/fixtures';
import { AboutPage } from './AboutPage';

describe('AboutPage', () => {
  it('shows the assumptions from the API', async () => {
    mockApi();
    render(<AboutPage />);

    expect(screen.getByRole('status')).toHaveTextContent('Annahmen werden geladen');
    const list = await screen.findByTestId('assumptions');
    expect(screen.getByText(/vergleicht zwei wöchentliche Abzüge des Marktstammdatenregisters/)).toBeInTheDocument();
    expect(list).toHaveTextContent('Performance Ratio: 0,80');
    expect(screen.getByRole('heading', { name: 'Jahresrückblick' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Anlagenkarte' })).toBeInTheDocument();
    expect(screen.getByText(/Betreiber, deren Firmenname Namen von Personen enthält/)).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Wärmepumpen-Wetter' })).toBeInTheDocument();
    expect(await screen.findByText(/Gütegrad von 0,45/)).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Balkonkraftwerke' })).toBeInTheDocument();
    expect(list).toHaveTextContent('Süd und 30° Neigung');
    expect(list).toHaveTextContent('Faktor 1,2');
    expect(list).toHaveTextContent('Erneuerbaren-Anteil im Netz 50 %, Börsenpreis 30 %, Solarprognose 20 %');
    expect(list).toHaveTextContent('die besten 3 zusammenhängenden Stunden');
    expect(list).toHaveTextContent('Ohne Netzprognose (für morgen meist noch nicht verfügbar) zählen nur Börsenpreis und Solarprognose');
    expect(list).toHaveTextContent('Die Stromampel stammt von Energy-Charts (Fraunhofer ISE)');
    expect(list).toHaveTextContent('gibt es nur für den laufenden Tag');
    expect(list).toHaveTextContent('Hat weniger als 95 % der Erzeugung eines Tages einen Preis, gilt der Tag als unvollständig');
    expect(screen.getByRole('link', { name: 'Open-Meteo' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Satellitendaten EUMETSAT LSA SAF' })).toBeInTheDocument();
    expect(screen.getByText(/Hochnebel/)).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Über mich' })).toBeInTheDocument();
    expect(screen.getByRole('img', { name: 'Thorsten Rinne' })).toBeInTheDocument();
    expect(screen.getByText(/Marktstammdatenregister/, { selector: 'a' }).parentElement).toHaveTextContent('Stand 14.12.2026');
    expect(screen.getByRole('heading', { name: 'Eigenversorgung' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Kommunale Anlagen' })).toBeInTheDocument();
    expect(screen.getByText(/400 g CO₂ je kWh/)).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Daten' })).toHaveAttribute('href', '/daten');
    expect(screen.getByRole('heading', { name: 'Gedankenspiel' })).toBeInTheDocument();
    expect(screen.getByTestId('scenario-assumptions')).toHaveTextContent('Wirkungsgrad eines vollen Lade- und Entladezyklus: 90 %');
    expect(screen.getByTestId('scenario-assumptions')).toHaveTextContent('950 kWh je kWp');
    expect(screen.getByText(/aller Anlagen in Schwabmünchen/)).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'E-Auto-Anteil' })).toBeInTheDocument();
    expect(screen.getByText(/Plug-in-Hybride/)).toBeInTheDocument();
    expect(screen.getByText(/Pkw mit Elektroantrieb/, { selector: 'a' }).parentElement).toHaveTextContent('Stand 01.12.2026');
    expect(screen.getByRole('link', { name: 'Gedankenspiel ausprobieren' })).toHaveAttribute('href', '/szenario');
    expect(screen.getByText(/nie natürliche Personen/)).toBeInTheDocument();
    expect(screen.getByTestId('equivalents')).toHaveTextContent('100 km mit dem E-Auto: 18,0 kWh – ADAC Ecotest');
    const consumption = screen.getByTestId('consumption-assumptions');
    expect(consumption).toHaveTextContent('76.500 MWh');
    expect(consumption).toHaveTextContent('Datenstand 2022');
    expect(consumption).toHaveTextContent('Sonntage und Feiertage in Bayern');
    expect(consumption).toHaveTextContent('50 %');
    expect(consumption).toHaveTextContent('44 %');
  });

  it('shows the source and estimate label for another place', async () => {
    mockApi({
      '/api/meta': {
        ...meta,
        assumptions: {
          ...meta.assumptions,
          consumption: {
            ...meta.assumptions.consumption!,
            annualMwh: 7_525_180,
            householdsMwh: 2_257_554,
            commercialMwh: 4_891_367,
            municipalMwh: 376_259,
            dataYear: 2025,
            reportRenewableShare: null,
            source: 'estimate',
            quality: 'estimated',
            qualityLabel: 'Schätzung',
            sourceName: 'Schätzung aus Einwohnerzahl × 5.000 kWh/Kopf',
            publisher: 'Eigene Schätzung; Bevölkerung: Statistisches Bundesamt (Destatis)',
            sourceUrl: 'https://www.umweltbundesamt.de/daten/umweltzustand-trends/energie/stromverbrauch',
            license: 'CC BY 4.0 (eigene Schätzung); Bevölkerungsdaten: © Statistisches Bundesamt (Destatis) mit Quellenangabe',
            method: 'München, Landeshauptstadt (Einwohnerzahl 1.505.036 × 5.000 kWh/Kopf und Jahr; Aufteilung Haushalte/Gewerbe/Kommune 30/65/5 %; Eigene Schätzung)',
            population: 1_505_036,
          },
        },
      },
    });
    render(<AboutPage />);

    const consumption = await screen.findByTestId('consumption-assumptions');
    expect(consumption).toHaveTextContent('7.525.180 MWh');
    expect(consumption).toHaveTextContent('Schätzung');
    expect(consumption).toHaveTextContent('Einwohnerzahl 1.505.036');
    expect(consumption).not.toHaveTextContent('Laut Energienutzungsplan');
  });

  it('marks unreported and estimated sectors and uses the place state', async () => {
    mockApi({
      '/api/meta': {
        ...meta,
        place: {
          plz: '20095',
          name: 'Hamburg',
          displayName: 'Hamburg',
          district: null,
          state: 'Hamburg',
          latitude: 53.55,
          longitude: 10,
          isDefault: false,
        },
        assumptions: {
          ...meta.assumptions,
          consumption: {
            ...meta.assumptions.consumption!,
            householdsMwh: 1_000,
            commercialMwh: 2_000,
            municipalMwh: 0,
            annualMwh: 3_000,
            unreportedSectors: ['municipal'],
            estimatedSectors: ['households'],
          },
        },
      },
    });
    render(<AboutPage />);
    expect(await screen.findByText(/Kommune nicht ausgewiesen/)).toBeInTheDocument();
    expect(screen.getByText(/Aufteilung auf Haushalte, Gewerbe und Kommune ist geschätzt/)).toBeInTheDocument();
    expect(screen.getByText(/Sonntage und Feiertage in Hamburg/)).toBeInTheDocument();
    expect(screen.getByText(/Postleitzahl 20095/)).toBeInTheDocument();
  });

  it('labels other fallback azimuths and handles errors', async () => {
    const { meta } = await import('../test/fixtures');
    mockApi({ '/api/meta': { ...meta, assumptions: { ...meta.assumptions, fallbackAzimuth: 45 } } });
    const { unmount } = render(<AboutPage />);
    expect(await screen.findByTestId('assumptions')).toHaveTextContent('45° (0° = Süd)');
    unmount();
    clearApiCache();

    mockApi({}, ['/api/meta']);
    render(<AboutPage />);
    expect(await screen.findByText('Annahmen konnten nicht geladen werden.')).toBeInTheDocument();
  });

  it('takes heat pump and balcony figures from the API', async () => {
    mockApi({
      '/api/heat-pump': { ...heatPump, assumptions: { ...heatPump.assumptions, heatingLimit: 14, indoorTemp: 21 } },
      '/api/balcony': { ...balcony, minGroup: 5 },
    });
    render(<AboutPage />);
    expect(await screen.findByText(/unter 14 °C zählt die Differenz zu 21 °C Raumtemperatur/)).toBeInTheDocument();
    expect(await screen.findByText(/erst ab 5 Geräten/)).toBeInTheDocument();
    expect(screen.getByText(/Ausrichtung der Anlagen zu dem Zeitpunkt, an dem die Datei erstellt wurde/)).toBeInTheDocument();
  });

  it('introduces the project and its author', async () => {
    mockApi();
    render(<AboutPage />);

    expect(screen.getByRole('heading', { level: 1, name: 'Über das Projekt' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Über mich' })).toBeInTheDocument();
    expect(screen.getByRole('img', { name: 'Thorsten Rinne' })).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'E-Mail' })).toHaveAttribute('href', 'mailto:thorsten@singoldstrom.de');
  });

  it('explains that the energy carrier decides what counts as renewable', async () => {
    mockApi();
    render(<AboutPage />);

    expect(screen.getByRole('heading', { name: 'Was als erneuerbar zählt' })).toBeInTheDocument();
    expect(screen.getByText(/Entscheidend ist der Energieträger aus dem Marktstammdatenregister, nicht der Anlagentyp/)).toBeInTheDocument();
    expect(screen.getByText(/Blockheizkraftwerke mit Erdgas\s+\(Kraft-Wärme-Kopplung\) erscheinen deshalb nur im Strommix/)).toBeInTheDocument();
    expect(screen.getByText(/Energienutzungsplan zählen nur regenerative Erzeugung/)).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Was zählt als erneuerbar?' })).toHaveAttribute('href', '/methodik#erneuerbar');
  });

  it('links the methodology, the source code and the data', async () => {
    mockApi();
    render(<AboutPage />);

    expect(screen.getByRole('link', { name: 'Methodik' })).toHaveAttribute('href', '/methodik');
    expect(screen.getByRole('heading', { name: 'Quellcode' })).toBeInTheDocument();
    expect(screen.getByText(/mit Claude Code gebaut/)).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'github.com/thorsten/singoldstrom.de' })).toHaveAttribute(
      'href',
      'https://github.com/thorsten/singoldstrom.de',
    );
    expect(screen.getByRole('link', { name: 'Daten' })).toHaveAttribute('href', '/daten');
    expect(screen.getByRole('link', { name: 'Status' })).toHaveAttribute('href', '/status');
  });
});
