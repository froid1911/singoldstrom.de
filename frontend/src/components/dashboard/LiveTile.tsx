import type { LiveData } from '../../api/types';
import { clockTime, formatEnergy, formatNumber } from '../../lib/format';

export function LiveTile({ live }: { live: LiveData }) {
  const delta = live.yesterdayKwh > 0 ? (live.todayKwhForecast - live.yesterdayKwh) / live.yesterdayKwh : null;

  return (
    <section aria-labelledby="live-heading" className="flex flex-col justify-center">
      <p className="flex items-center gap-2.5 text-sm font-semibold text-hero-muted">
        <span className="live-dot inline-block h-2.5 w-2.5 rounded-full bg-sun" aria-hidden="true" />
        Live-Schätzung{live.timestamp ? `, Stand ${clockTime(live.timestamp)} Uhr` : ''}
      </p>
      <h1 id="live-heading" className="mt-3 font-display text-2xl font-medium text-white sm:text-3xl">
        Schwabmünchen erzeugt gerade
      </h1>
      <p className="mt-1 font-display font-semibold leading-none text-white tabular-nums" data-testid="live-kw">
        <span className="text-live-mobile sm:text-live">{formatNumber(live.currentKw)}</span>
        <span className="ml-3 text-3xl font-medium text-hero-muted sm:text-4xl">kW</span>
      </p>
      {live.greenCharging ? (
        <p className="mt-4">
          <a href="#ladesaeulen" className="inline-flex min-h-11 items-center gap-2 rounded-full bg-sun px-4 font-semibold text-[#0b1330]">
            Jetzt grün laden
          </a>
        </p>
      ) : null}
      <p className="mt-4 max-w-xl text-hero-muted">
        Geschätzt aus allen Solaranlagen der Stadt im Marktstammdatenregister und der aktuellen Sonneneinstrahlung.{' '}
        <a href="/ueber" className="underline hover:text-white">
          So rechnen wir
        </a>
      </p>
      <dl className="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <Tile label="Heute bisher" value={formatEnergy(live.todayKwhSoFar)} />
        <Tile
          label="Prognose heute"
          value={formatEnergy(live.todayKwhForecast)}
          note={delta === null ? undefined : `${delta >= 0 ? '+' : '−'}${formatNumber(Math.abs(delta) * 100)} % zu gestern`}
        />
        <Tile label="Gestern" value={formatEnergy(live.yesterdayKwh)} />
      </dl>
    </section>
  );
}

function Tile({ label, value, note }: { label: string; value: string; note?: string | undefined }) {
  return (
    <div className="rounded-tile bg-hero-card px-4 py-3">
      <dt className="text-sm text-hero-muted">{label}</dt>
      <dd className="font-display text-xl font-semibold text-white tabular-nums">{value}</dd>
      {note ? <dd className="text-xs text-hero-muted tabular-nums">{note}</dd> : null}
    </div>
  );
}
