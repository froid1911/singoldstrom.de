import type { Meta } from '../../api/types';
import { useApi } from '../../hooks/useApi';

/** Quellenzeile für den Stromverbrauch des aktuell gewählten Orts */
export function ConsumptionSource() {
  const meta = useApi<Meta>('/api/meta');
  if (meta.status === 'loading') {
    return <li>Stromverbrauch: Quelle wird geladen …</li>;
  }
  if (meta.status === 'error') {
    return <li>Stromverbrauch: Quelle derzeit nicht verfügbar</li>;
  }
  const consumption = meta.data.assumptions.consumption;
  if (!consumption) {
    return <li>Stromverbrauch: keine Quelle verfügbar</li>;
  }
  const year = consumption.dataYear != null ? `, Datenstand ${consumption.dataYear}` : '';
  return (
    <li>
      Stromverbrauch:{' '}
      {consumption.sourceUrl ? (
        <a className="underline hover:text-white" href={consumption.sourceUrl}>
          {consumption.sourceName}
        </a>
      ) : (
        consumption.sourceName
      )}
      {consumption.publisher ? `, ${consumption.publisher}` : ''} ({consumption.qualityLabel}
      {year}); Lastprofile:{' '}
      <a className="underline hover:text-white" href="https://www.bdew.de/energie/standardlastprofile-strom/">
        BDEW
      </a>
    </li>
  );
}
