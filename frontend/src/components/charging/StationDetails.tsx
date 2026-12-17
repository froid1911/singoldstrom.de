import type { ChargingStationFeature } from '../../api/types';
import { formatDate, formatNumber } from '../../lib/format';

export function PowerBadge({ station }: { station: ChargingStationFeature }) {
  const fast = station.properties.type === 'fast';
  return (
    <span
      className={`inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums text-text ${fast ? 'bg-fast-soft' : 'bg-normal-soft'}`}
    >
      {formatNumber(station.properties.powerKw)} kW · {fast ? 'Schnell' : 'Normal'}
    </span>
  );
}

/** Inhalt von Popup und Listeneintrag */
export function StationDetails({ station }: { station: ChargingStationFeature }) {
  const { properties } = station;
  return (
    <div className="space-y-1 text-sm">
      <p className="font-semibold">{properties.operator}</p>
      <p>
        {properties.street}, {properties.postalCode} {properties.city}
      </p>
      <p>
        {formatNumber(properties.chargePoints)} {properties.chargePoints === 1 ? 'Ladepunkt' : 'Ladepunkte'}
        {properties.connectors.length > 0 ? ` · ${properties.connectors.join(', ')}` : ''}
      </p>
      {properties.commissionedAt ? <p className="text-muted">In Betrieb seit {formatDate(properties.commissionedAt)}</p> : null}
    </div>
  );
}
