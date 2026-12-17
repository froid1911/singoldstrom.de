import type { Summary } from '../../api/types';
import { formatEnergy, formatNumber, formatPeak } from '../../lib/format';

export interface Kpi {
  label: string;
  value: string;
  delta: string;
}

export function summaryKpis(summary: Summary): Kpi[] {
  const { pv, storage, charging, year } = summary;
  return [
    { label: 'Installierte PV-Leistung', value: formatPeak(pv.installedKwp), delta: `+${formatPeak(pv.addedKwpThisYear)} in ${year}` },
    { label: 'Solaranlagen', value: formatNumber(pv.unitCount), delta: `+${formatNumber(pv.addedUnitsThisYear)} in ${year}` },
    { label: 'Batteriespeicher', value: formatEnergy(storage.capacityKwh), delta: `+${formatEnergy(storage.addedKwhThisYear)} in ${year}` },
    {
      label: 'Öffentliche Ladepunkte',
      value: formatNumber(charging.chargePointCount),
      delta: `+${formatNumber(charging.addedChargePointsThisYear)} in ${year}, davon ${formatNumber(charging.fastChargePointCount)} schnell`,
    },
  ];
}

/** KPI-Reihe; überlappt die dunkle Kopfzone um 40 px (DESIGN.md) */
export function KpiRow({ kpis }: { kpis: Kpi[] }) {
  return (
    <section aria-label="Kennzahlen" className="container-page relative z-10 -mt-10">
      <dl className="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-4">
        {kpis.map((kpi) => (
          <div key={kpi.label} className="card !p-6">
            <dt className="text-sm font-semibold text-muted">{kpi.label}</dt>
            <dd className="mt-1 font-display text-kpi font-semibold leading-tight tabular-nums">{kpi.value}</dd>
            <dd className="mt-1 text-sm font-semibold text-delta tabular-nums">{kpi.delta}</dd>
          </div>
        ))}
      </dl>
    </section>
  );
}
