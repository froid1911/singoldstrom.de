import type { Meta, StatusLevel, StatusResponse } from '../api/types';
import { useApi } from '../hooks/useApi';
import { formatDateTime } from '../lib/format';
import { ProsePage } from './ProsePage';

const LEVEL: Record<StatusLevel, { text: string; dot: string }> = {
  green: { text: 'Aktuell', dot: 'bg-signal-green' },
  yellow: { text: 'Verzögert', dot: 'bg-signal-yellow' },
  red: { text: 'Gestört', dot: 'bg-signal-red' },
  unknown: { text: 'Noch keine Daten', dot: 'bg-hero-line' },
};

export function StatusPage() {
  const status = useApi<StatusResponse>('/api/status');
  const meta = useApi<Meta>('/api/meta');

  return (
    <ProsePage title="Status">
      <p>Wann die Daten zuletzt aktualisiert wurden, je Quelle. Die Seite lädt bei jedem Aufruf neu.</p>
      {status.status === 'ok' ? (
        <ul aria-label="Datenquellen" className="!list-none !pl-0 space-y-3">
          {status.data.sources.map((source) => (
            <li key={source.key} className="flex gap-3">
              <span aria-hidden="true" className={`mt-1.5 inline-block h-3 w-3 shrink-0 rounded-full ${LEVEL[source.level].dot}`} />
              <div>
                <p className="font-semibold">
                  {source.label}: <span>{LEVEL[source.level].text}</span>
                </p>
                <p className="text-sm">{statusLine(source)}</p>
                {source.note ? <p className="text-sm">{source.note}</p> : null}
              </div>
            </li>
          ))}
        </ul>
      ) : status.status === 'error' ? (
        <p role="alert">Der Status konnte nicht geladen werden.</p>
      ) : (
        <p>Wird geladen …</p>
      )}
      <p>
        Gelb heißt: später als üblich aktualisiert. Rot heißt: so alt, dass die Daten als veraltet gelten, oder der letzte
        Import ist fehlgeschlagen.
      </p>
      {meta.status === 'ok' && meta.data.assumptions.consumption ? (
        <p data-testid="consumption-status">
          Stromverbrauch: {meta.data.assumptions.consumption.sourceName} ({meta.data.assumptions.consumption.qualityLabel}
          {meta.data.assumptions.consumption.dataYear != null
            ? `, Datenstand ${meta.data.assumptions.consumption.dataYear}`
            : ''}
          {meta.data.assumptions.consumption.fetchedAt
            ? `, zuletzt geladen ${formatDateTime(meta.data.assumptions.consumption.fetchedAt)} Uhr`
            : ', keine externe Cache-Aktualisierung'}
          {meta.data.assumptions.consumption.cacheStale === true
            ? ' – Cache veraltet'
            : meta.data.assumptions.consumption.cacheStale === false
              ? ' – Cache aktuell'
              : ''}
          )
        </p>
      ) : meta.status === 'error' ? (
        <p role="alert">Die Verbrauchsquelle konnte nicht geladen werden.</p>
      ) : null}
    </ProsePage>
  );
}

/** „Zuletzt erfolgreich …, letzter Lauf fehlgeschlagen. Daten bis …“; ohne Lauf, aber mit Daten nur der Datenstand */
function statusLine(source: StatusResponse['sources'][number]): string {
  const run = source.lastSuccessAt
    ? `Zuletzt erfolgreich: ${formatDateTime(source.lastSuccessAt)} Uhr`
    : source.dataUntil
      ? ''
      : 'Noch nie erfolgreich';
  const failed = source.lastRunOk === false ? `${run ? ', l' : 'L'}etzter Lauf fehlgeschlagen` : '';
  const data = source.dataUntil ? `${run || failed ? '. ' : ''}Daten bis ${formatDateTime(source.dataUntil)} Uhr` : '';
  return `${run}${failed}${data}`;
}
