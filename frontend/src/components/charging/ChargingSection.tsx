import { lazy, Suspense, useCallback, useState } from 'react';
import type { ChargingStations, ChargingType } from '../../api/types';
import { useApi } from '../../hooks/useApi';
import { formatNumber } from '../../lib/format';
import { usePlace } from '../../place/PlaceContext';
import { PowerBadge, StationDetails } from './StationDetails';

const StationMap = lazy(() => import('./StationMap'));

type Filter = 'all' | ChargingType;

const FILTERS: { key: Filter; label: string }[] = [
  { key: 'all', label: 'Alle' },
  { key: 'normal', label: 'Normal' },
  { key: 'fast', label: 'Schnell' },
];

/** Stationen pro Seite in der Liste; die Karte zeigt immer alle gefilterten Stationen. */
export const PAGE_SIZE = 50;

export function ChargingSection({ stations }: { stations: ChargingStations }) {
  const { placeName } = usePlace();
  const [filter, setFilter] = useState<Filter>('all');
  const [page, setPage] = useState(0);
  const [selected, setSelected] = useState<string | null>(null);
  const truncated = stations.truncated === true;
  if (truncated) {
    return <TruncatedChargingSection stations={stations} />;
  }
  const visible = stations.features.filter((station) => filter === 'all' || station.properties.type === filter);
  const points = visible.reduce((sum, station) => sum + station.properties.chargePoints, 0);
  const pageCount = Math.max(1, Math.ceil(visible.length / PAGE_SIZE));
  const currentPage = Math.min(page, pageCount - 1);
  const pageItems = visible.slice(currentPage * PAGE_SIZE, (currentPage + 1) * PAGE_SIZE);
  const inArea = stations.scope === 'area';

  const selectStation = (id: string): void => {
    setSelected(id);
    const index = visible.findIndex((station) => station.id === id);
    if (index >= 0) {
      setPage(Math.floor(index / PAGE_SIZE));
    }
  };

  return (
    <section aria-labelledby="charging-map-heading" className="card">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 id="charging-map-heading" className="text-h2 font-semibold">
            Karte und Liste
          </h2>
          <p className="text-sm text-muted" aria-live="polite">
            {inArea
              ? `${formatNumber(visible.length)} Standorte mit ${formatNumber(points)} Ladepunkten in ${placeName}`
              : `${formatNumber(visible.length)} Standorte mit ${formatNumber(points)} Ladepunkten im Umkreis von 5 km`}
          </p>
        </div>
        <div role="group" aria-label="Ladeart filtern" className="flex w-full gap-1 rounded-full bg-track p-1 sm:w-auto">
          {FILTERS.map((item) => (
            <button
              key={item.key}
              type="button"
              aria-pressed={filter === item.key}
              onClick={() => {
                setFilter(item.key);
                setPage(0);
                setSelected(null);
              }}
              className={`min-h-11 flex-auto rounded-full px-3 py-1 text-sm leading-tight font-semibold sm:flex-none sm:px-4 ${filter === item.key ? 'bg-btn text-btn-text' : 'text-muted hover:text-text'}`}
            >
              {item.label}
            </button>
          ))}
        </div>
      </div>

      <div className="mt-5 grid grid-cols-[minmax(0,1fr)] gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div className="h-96 lg:h-[36rem]">
          <Suspense fallback={<div className="h-full rounded-tile bg-track" role="status">Karte wird geladen …</div>}>
            <StationMap stations={visible} selected={selected} onSelect={selectStation} center={stations.center} />
          </Suspense>
        </div>
        <div className="flex max-h-[36rem] min-h-0 flex-col">
          <ul className="min-h-0 flex-1 space-y-2 overflow-y-auto pr-1" aria-label="Liste der Ladestandorte">
            {pageItems.map((station) => (
              <li key={station.id}>
                <button
                  type="button"
                  onClick={() => selectStation(station.id)}
                  aria-pressed={selected === station.id}
                  className={`w-full rounded-tile border p-3 text-left transition-colors ${selected === station.id ? 'border-normal' : 'border-line hover:border-muted'}`}
                >
                  <span className="mb-1 flex items-start justify-between gap-2">
                    <PowerBadge station={station} />
                  </span>
                  <StationDetails station={station} />
                </button>
              </li>
            ))}
          </ul>
          {pageCount > 1 ? (
            <nav aria-label="Seitennavigation Ladestandorte" className="mt-2 flex items-center justify-between gap-2 text-sm">
              <button
                type="button"
                onClick={() => setPage(Math.max(0, currentPage - 1))}
                disabled={currentPage === 0}
                className="inline-flex min-h-11 items-center rounded-full border border-line px-3 font-semibold hover:border-muted disabled:opacity-50"
              >
                Zurück
              </button>
              <span className="text-muted" aria-live="polite">
                Seite {currentPage + 1} von {pageCount}
              </span>
              <button
                type="button"
                onClick={() => setPage(Math.min(pageCount - 1, currentPage + 1))}
                disabled={currentPage >= pageCount - 1}
                className="inline-flex min-h-11 items-center rounded-full border border-line px-3 font-semibold hover:border-muted disabled:opacity-50"
              >
                Weiter
              </button>
            </nav>
          ) : null}
        </div>
      </div>
    </section>
  );
}

function TruncatedChargingSection({ stations }: { stations: ChargingStations }) {
  const { placeName } = usePlace();
  const [filter, setFilter] = useState<Filter>('all');
  const [viewport, setViewport] = useState<{ bbox: string; zoom: number } | null>(null);
  const mapUrl =
    viewport !== null
      ? `/api/charging-stations?bbox=${encodeURIComponent(viewport.bbox)}&zoom=${viewport.zoom}`
      : '/api/charging-stations';
  const mapData = useApi<ChargingStations>(mapUrl);
  const mapStations = viewport !== null && mapData.status === 'ok' ? mapData.data : stations;
  const visible = mapStations.features.filter((station) => filter === 'all' || station.properties.type === filter);
  const handleViewport = useCallback((bbox: string, zoom: number): void => {
    setViewport((previous) => (previous?.bbox === bbox && previous.zoom === zoom ? previous : { bbox, zoom }));
  }, []);

  return (
    <section aria-labelledby="charging-map-heading" className="card">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 id="charging-map-heading" className="text-h2 font-semibold">
            Karte und Liste
          </h2>
          <p className="text-sm text-muted" aria-live="polite">
            {formatNumber(stations.totalStations ?? 0)} Ladestandorte in {placeName}. Die Karte zeigt Cluster; beim
            Vergrößern werden einzelne Standorte sichtbar. Die Kennzahlen oben gelten für das gesamte Gebiet.
          </p>
        </div>
        <div role="group" aria-label="Ladeart filtern" className="flex w-full gap-1 rounded-full bg-track p-1 sm:w-auto">
          {FILTERS.map((item) => (
            <button
              key={item.key}
              type="button"
              aria-pressed={filter === item.key}
              onClick={() => setFilter(item.key)}
              className={`min-h-11 flex-auto rounded-full px-3 py-1 text-sm leading-tight font-semibold sm:flex-none sm:px-4 ${filter === item.key ? 'bg-btn text-btn-text' : 'text-muted hover:text-text'}`}
            >
              {item.label}
            </button>
          ))}
        </div>
      </div>
      <div className="mt-5 h-96 lg:h-[36rem]">
        <Suspense fallback={<div className="h-full rounded-tile bg-track" role="status">Karte wird geladen …</div>}>
          <StationMap
            stations={visible}
            selected={null}
            onSelect={() => undefined}
            center={stations.center}
            onViewportChange={handleViewport}
          />
        </Suspense>
      </div>
    </section>
  );
}
