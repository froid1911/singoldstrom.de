import type { Wind } from '../../api/types';
import { clockTime, formatDateTime, formatNumber, formatPercent, formatPower } from '../../lib/format';

/**
 * Geschätzte Windleistung aus der installierten Windleistung im MaStR und der Windgeschwindigkeit in 100 m Höhe.
 * Ohne Windanlagen oder aktuelle Windwerte zeigt die Karte keine erfundene Zahl.
 */
export function WindCard({ data }: { data: Wind }) {
  if (data.units === 0 || data.capacityKw <= 0) {
    return null;
  }
  const modelled = data.assumptions.source;

  return (
    <section aria-labelledby="wind-heading" className="card">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="wind-heading" className="text-h2 font-semibold">
          Windkraft jetzt
        </h2>
        <a className="text-sm text-muted underline" href="/methodik#wind-live">
          Schätzung aus Windprognose
        </a>
      </div>
      {data.nowKw === null ? (
        <>
          <p className="mt-2 font-display text-2xl font-semibold">keine aktuellen Daten</p>
          {data.asOf === null ? null : <p className="mt-1 text-sm text-muted">Letzter Windwert: {formatDateTime(data.asOf)} Uhr</p>}
        </>
      ) : (
        <>
          <p className="mt-2 font-display text-3xl font-semibold tabular-nums">{formatPower(data.nowKw)}</p>
          <p className="mt-1">
            {data.consumptionShare === null ? null : (
              <>Das sind rund {formatPercent(data.consumptionShare)} des geschätzten Verbrauchs der Stadt. </>
            )}
            {formatNumber(data.units)} {data.units === 1 ? 'Anlage' : 'Anlagen'} mit zusammen {formatPower(data.capacityKw)}.
          </p>
          <p className="mt-1 text-sm text-muted">
            {data.asOf === null ? null : <>Stand {clockTime(data.asOf)} Uhr. </>}
            Schätzung aus Windgeschwindigkeit in 100 m Höhe ({modelled}) und MaStR-Leistung, keine Messung.
          </p>
        </>
      )}
    </section>
  );
}
