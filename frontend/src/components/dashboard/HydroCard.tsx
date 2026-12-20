import type { Hydro } from '../../api/types';
import { clockTime, formatDateTime, formatNumber, formatPercent, formatPower } from '../../lib/format';

/**
 * Geschätzte Leistung aller Wasserkraftanlagen der Stadt aus den Abflusspegeln. Ohne Kalibrierung erscheint nichts;
 * sind die Pegelwerte zu alt, steht das da, statt eine Zahl zu zeigen.
 */
export function HydroCard({ data }: { data: Hydro }) {
  if (!data.calibrated || data.units === 0) {
    return null;
  }
  const sourceLabel: Record<Hydro['gauges'][number]['source'], string> = {
    hnd: 'HND Bayern',
    pegelonline: 'PEGELONLINE',
    glofas: 'GloFAS-Modell',
  };
  const flows = data.gauges
    .filter((gauge): gauge is Hydro['gauges'][number] & { flowM3s: number } => gauge.flowM3s !== null)
    .map((gauge) =>
      gauge.source === 'hnd'
        ? `${gauge.river} ${formatNumber(gauge.flowM3s, 2)} m³/s`
        : `${gauge.river} ${formatNumber(gauge.flowM3s, 2)} m³/s (${sourceLabel[gauge.source]})`,
    )
    .join(', ');
  const modelled = data.gauges.some((gauge) => gauge.source === 'glofas');

  return (
    <section aria-labelledby="hydro-heading" className="card">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="hydro-heading" className="text-h2 font-semibold">
          Wasserkraft jetzt
        </h2>
        <a className="text-sm text-muted underline" href="/methodik#wasserkraft">
          Schätzung aus Abflusspegeln
        </a>
      </div>
      {data.nowKw === null ? (
        <>
          <p className="mt-2 font-display text-2xl font-semibold">keine aktuellen Daten</p>
          {data.asOf === null ? null : <p className="mt-1 text-sm text-muted">Letzter Pegelwert: {formatDateTime(data.asOf)} Uhr</p>}
        </>
      ) : (
        <>
          <p className="mt-2 font-display text-3xl font-semibold tabular-nums">{formatPower(data.nowKw)}</p>
          <p className="mt-1">
            {data.consumptionShare === null ? null : <>Das sind rund {formatPercent(data.consumptionShare)} des geschätzten Verbrauchs der Stadt. </>}
            {formatNumber(data.units)} {data.units === 1 ? 'Anlage' : 'Anlagen'} mit zusammen {formatPower(data.capacityKw)}.
          </p>
          <p className="mt-1 text-sm text-muted">
            {data.asOf === null ? null : <>Stand {clockTime(data.asOf)} Uhr. </>}
            {flows === '' ? null : <>Abfluss: {flows}.</>}
          </p>
          {modelled ? (
            <p className="mt-1 text-sm text-muted">
              Für dieses Gebiet gibt es keinen amtlichen Pegel; der Abfluss stammt aus dem GloFAS-Modell (Tageswert).
            </p>
          ) : null}
        </>
      )}
    </section>
  );
}
