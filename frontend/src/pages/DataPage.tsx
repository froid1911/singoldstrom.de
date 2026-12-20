import type { ReactNode } from 'react';
import type { Meta, SourceEntry } from '../api/types';
import { useApi, withPlaceParam } from '../hooks/useApi';
import { usePlace } from '../place/PlaceContext';
import { ProsePage } from './ProsePage';

interface DataFile {
  name: string;
  title: string;
  columns: string;
  sourceKeys: string[];
  sourceNote?: string;
  ownLicense?: string;
  licenseNote?: string;
}

const FILES: DataFile[] = [
  {
    name: 'tagesertraege',
    title: 'Tageserträge',
    columns: 'day (Datum), energy_kwh, peak_kw, green_minutes, satellite_corrected (1 = mit Satellitendaten nachkorrigiert)',
    sourceKeys: ['mastr', 'open-meteo'],
    sourceNote: 'Schätzung von Singoldstrom',
    ownLicense: 'CC BY 4.0, Namensnennung „Singoldstrom, Daten verändert“',
  },
  {
    name: 'zubau',
    title: 'Zubau pro Jahr',
    columns: 'year, added_units, cumulative_units, added_kwp, cumulative_kwp, added_storage_kwh, cumulative_storage_kwh',
    sourceKeys: ['mastr'],
    licenseNote: 'Daten verändert (auf {place} gefiltert und zusammengefasst)',
  },
  {
    name: 'nutzungsbereiche',
    title: 'Nutzungsbereiche',
    columns: 'group (usage = Nutzung, location = Lage), segment, units, kwp, share (Anteil an der Leistung, 0–1)',
    sourceKeys: ['mastr'],
    licenseNote: 'Daten verändert (zusammengefasst)',
  },
  {
    name: 'e-auto-anteil',
    title: 'E-Auto-Anteil',
    columns: 'municipality, ags (Gemeindeschlüssel), reported_at (Stichtag), ev_share_percent',
    sourceKeys: ['kba'],
    licenseNote: 'eigene Darstellung',
  },
];

function SourceLinks({
  sourceKeys,
  sources,
}: {
  sourceKeys: string[];
  sources: Map<string, SourceEntry>;
}): ReactNode {
  return sourceKeys.map((key, index) => {
    const source = sources.get(key);
    return (
      <span key={key}>
        {index > 0 ? ' und ' : null}
        {source ? <a href={source.url}>{source.name}</a> : key}
        {source ? ` (${source.publisher})` : null}
      </span>
    );
  });
}

function LicenseText({
  file,
  sources,
  placeName,
}: {
  file: DataFile;
  sources: Map<string, SourceEntry>;
  placeName: string;
}): string {
  const licenses = [
    ...new Set(
      file.sourceKeys
        .map((key) => sources.get(key)?.license)
        .filter((license): license is string => license !== undefined),
    ),
  ];
  const note = file.licenseNote?.replace('{place}', placeName);
  return [file.ownLicense, ...licenses, note].filter((part): part is string => part !== undefined).join('; ');
}

export function DataPage() {
  const { areaKey, plz, placeName } = usePlace();
  const meta = useApi<Meta>('/api/meta');
  const sources =
    meta.status === 'ok' ? new Map(meta.data.sources.map((source) => [source.key, source])) : null;
  const sourceEntries =
    sources === null
      ? null
      : [...new Set(FILES.flatMap((file) => file.sourceKeys))]
          .map((key) => sources.get(key))
          .filter((source): source is SourceEntry => source !== undefined);

  return (
    <ProsePage title="Daten">
      <p>
        Die Zahlen hinter dem Dashboard für {placeName} als CSV-Dateien zum Weiterverwenden. Alle Dateien sind zusammengefasst und
        enthalten keine einzelnen Anlagen.
      </p>
      {FILES.map((file) => (
        <section key={file.name} aria-labelledby={`file-${file.name}`}>
          <h2 id={`file-${file.name}`}>{file.title}</h2>
          <p>
            <a href={withPlaceParam(`/api/data/${file.name}.csv`, areaKey === null ? plz : null, areaKey)} download>
              singoldstrom-{file.name}.csv herunterladen
            </a>
          </p>
          <ul>
            <li>Spalten: {file.columns}</li>
            <li>
              Quelle:{' '}
              {sources === null ? (
                'Quellen werden geladen …'
              ) : (
                <>
                  <SourceLinks sourceKeys={file.sourceKeys} sources={sources} />
                  {file.sourceNote ? ` – ${file.sourceNote}` : ''}
                </>
              )}
            </li>
            <li>
              Lizenz:{' '}
              {sources === null ? (
                'Lizenzen werden geladen …'
              ) : (
                <LicenseText file={file} sources={sources} placeName={placeName} />
              )}
            </li>
          </ul>
        </section>
      ))}
      <h2>Format</h2>
      <p>
        UTF-8, Komma als Trennzeichen, Punkt als Dezimalzeichen, erste Zeile mit Spaltennamen. In Excel über „Daten“ → „Aus
        Text/CSV“ öffnen und als Trennzeichen „Komma“ wählen; ein Doppelklick auf die Datei liest sie mit deutschen
        Einstellungen falsch ein.
      </p>
      <h2>Lizenzen</h2>
      <p>
        Eigene Schätzungen stehen unter{' '}
        <a href="https://creativecommons.org/licenses/by/4.0/deed.de">CC BY 4.0</a>.
        {sourceEntries === null ? (
          ' Die Lizenzen der Ursprungsdaten werden geladen …'
        ) : (
          <>
            {' '}
            Die Lizenzen der Ursprungsdaten gelten weiter:{' '}
            {sourceEntries.map((source, index) => (
              <span key={source.key}>
                {index > 0 ? ', ' : ''}
                <a href={source.url}>{source.name}</a> ({source.license})
              </span>
            ))}
            .
          </>
        )}
      </p>
    </ProsePage>
  );
}
